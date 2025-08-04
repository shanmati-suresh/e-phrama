<?php
require_once 'config/config.php';

// Require login to access profile
requireLogin();

$user_data = [];
$error = '';
$success = '';

try {
    $database = new Database();
    $db = $database->connect();
    
    // Get user data with additional statistics using subqueries
    $userQuery = "SELECT u.*,
                        (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.user_id) as total_orders,
                        (SELECT COALESCE(SUM(o.total_amount), 0) FROM orders o WHERE o.user_id = u.user_id) as total_spent,
                        (SELECT COUNT(*) FROM cart c WHERE c.user_id = u.user_id) as cart_items,
                        (SELECT COUNT(*) FROM search_history sh WHERE sh.user_id = u.user_id) as total_searches
                 FROM users u 
                 WHERE u.user_id = :user_id";
    $userStmt = $db->prepare($userQuery);
    $userStmt->bindParam(':user_id', $_SESSION['user_id']);
    $userStmt->execute();
    $user_data = $userStmt->fetch(PDO::FETCH_ASSOC);
    
    // Handle profile update
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $first_name = sanitizeInput($_POST['first_name']);
        $last_name = sanitizeInput($_POST['last_name']);
        $email = sanitizeInput($_POST['email']);
        $phone = sanitizeInput($_POST['phone']);
        $address = sanitizeInput($_POST['address']);
        $city = sanitizeInput($_POST['city']);
        $state = sanitizeInput($_POST['state']);
        $zip_code = sanitizeInput($_POST['zip_code']);
        
        // Validation
        if (empty($first_name) || empty($last_name) || empty($email)) {
            $error = 'Please fill in all required fields';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address';
        } else {
            // Check if email is already taken by another user
            $emailCheckQuery = "SELECT user_id FROM users WHERE email = :email AND user_id != :user_id";
            $emailCheckStmt = $db->prepare($emailCheckQuery);
            $emailCheckStmt->bindParam(':email', $email);
            $emailCheckStmt->bindParam(':user_id', $_SESSION['user_id']);
            $emailCheckStmt->execute();
            
            if ($emailCheckStmt->rowCount() > 0) {
                $error = 'Email address is already registered to another account';
            } else {
                // Update user profile
                $updateQuery = "UPDATE users SET 
                               first_name = :first_name,
                               last_name = :last_name,
                               email = :email,
                               phone = :phone,
                               address = :address,
                               city = :city,
                               state = :state,
                               zip_code = :zip_code
                               WHERE user_id = :user_id";
                
                $updateStmt = $db->prepare($updateQuery);
                $updateStmt->bindParam(':first_name', $first_name);
                $updateStmt->bindParam(':last_name', $last_name);
                $updateStmt->bindParam(':email', $email);
                $updateStmt->bindParam(':phone', $phone);
                $updateStmt->bindParam(':address', $address);
                $updateStmt->bindParam(':city', $city);
                $updateStmt->bindParam(':state', $state);
                $updateStmt->bindParam(':zip_code', $zip_code);
                $updateStmt->bindParam(':user_id', $_SESSION['user_id']);
                
                if ($updateStmt->execute()) {
                    $success = 'Profile updated successfully!';
                    
                    // Update session data
                    $_SESSION['first_name'] = $first_name;
                    $_SESSION['last_name'] = $last_name;
                    $_SESSION['email'] = $email;
                    
                    // Refresh user data
                    $userStmt->execute();
                    $user_data = $userStmt->fetch(PDO::FETCH_ASSOC);
                } else {
                    $error = 'Failed to update profile. Please try again.';
                }
            }
        }
    }
    
    // Get recent orders using JOIN
    $recentOrdersQuery = "SELECT o.*, COUNT(oi.order_item_id) as item_count
                         FROM orders o 
                         LEFT JOIN order_items oi ON o.order_id = oi.order_id
                         WHERE o.user_id = :user_id 
                         GROUP BY o.order_id
                         ORDER BY o.order_date DESC 
                         LIMIT 5";
    $recentOrdersStmt = $db->prepare($recentOrdersQuery);
    $recentOrdersStmt->bindParam(':user_id', $_SESSION['user_id']);
    $recentOrdersStmt->execute();
    $recent_orders = $recentOrdersStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get recent search history
    $searchHistoryQuery = "SELECT search_term, search_date, results_count 
                          FROM search_history 
                          WHERE user_id = :user_id 
                          ORDER BY search_date DESC 
                          LIMIT 10";
    $searchHistoryStmt = $db->prepare($searchHistoryQuery);
    $searchHistoryStmt->bindParam(':user_id', $_SESSION['user_id']);
    $searchHistoryStmt->execute();
    $search_history = $searchHistoryStmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $error = "Error loading profile: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - E-Pharmacy</title>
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
                        <span class="cart-count" id="cartCount">0</span>
                    </a>
                    <div class="dropdown">
                        <button class="dropdown-btn">
                            <i class="fas fa-user"></i>
                            <?php echo htmlspecialchars($_SESSION['username']); ?>
                            <i class="fas fa-chevron-down"></i>
                        </button>
                        <div class="dropdown-content">
                            <a href="profile.php" class="active"><i class="fas fa-user-circle"></i> Profile</a>
                            <a href="orders.php"><i class="fas fa-box"></i> My Orders</a>
                            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main style="padding: 2rem 0;">
        <div class="container">
            <div class="page-header" style="margin-bottom: 2rem;">
                <h1><i class="fas fa-user-circle"></i> My Profile</h1>
                <nav style="color: #666; font-size: 0.9rem;">
                    <a href="index.php" style="color: #3498db; text-decoration: none;">Home</a> 
                    <span> / </span>
                    <span>Profile</span>
                </nav>
            </div>

            <div style="display: grid; grid-template-columns: 300px 1fr; gap: 2rem;">
                <!-- Profile Sidebar -->
                <aside class="profile-sidebar" style="background: white; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); height: fit-content;">
                    <!-- Profile Summary -->
                    <div style="padding: 2rem; text-align: center; border-bottom: 1px solid #eee;">
                        <div style="width: 80px; height: 80px; background: linear-gradient(135deg, #3498db, #2c3e50); border-radius: 50%; margin: 0 auto 1rem; display: flex; align-items: center; justify-content: center; color: white; font-size: 2rem;">
                            <?php echo strtoupper(substr($user_data['first_name'], 0, 1) . substr($user_data['last_name'], 0, 1)); ?>
                        </div>
                        <h3 style="margin: 0 0 0.5rem 0; color: #2c3e50;">
                            <?php echo htmlspecialchars($user_data['first_name'] . ' ' . $user_data['last_name']); ?>
                        </h3>
                        <p style="color: #666; margin: 0; font-size: 0.9rem;">
                            @<?php echo htmlspecialchars($user_data['username']); ?>
                        </p>
                        <p style="color: #666; margin: 0.5rem 0 0 0; font-size: 0.8rem;">
                            Member since <?php echo date('M Y', strtotime($user_data['registration_date'])); ?>
                        </p>
                    </div>
                    
                    <!-- Profile Stats -->
                    <div style="padding: 1.5rem;">
                        <h4 style="margin: 0 0 1rem 0; color: #2c3e50;">Account Statistics</h4>
                        
                        <div style="display: grid; gap: 1rem;">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span style="color: #666; display: flex; align-items: center; gap: 0.5rem;">
                                    <i class="fas fa-shopping-bag"></i>
                                    Total Orders
                                </span>
                                <span style="font-weight: bold; color: #2c3e50;"><?php echo $user_data['total_orders']; ?></span>
                            </div>
                            
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span style="color: #666; display: flex; align-items: center; gap: 0.5rem;">
                                    <i class="fas fa-dollar-sign"></i>
                                    Total Spent
                                </span>
                                <span style="font-weight: bold; color: #e74c3c;"><?php echo formatPrice($user_data['total_spent']); ?></span>
                            </div>
                            
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span style="color: #666; display: flex; align-items: center; gap: 0.5rem;">
                                    <i class="fas fa-shopping-cart"></i>
                                    Cart Items
                                </span>
                                <span style="font-weight: bold; color: #3498db;"><?php echo $user_data['cart_items']; ?></span>
                            </div>
                            
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span style="color: #666; display: flex; align-items: center; gap: 0.5rem;">
                                    <i class="fas fa-search"></i>
                                    Searches
                                </span>
                                <span style="font-weight: bold; color: #666;"><?php echo $user_data['total_searches']; ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Quick Actions -->
                    <div style="padding: 1.5rem; border-top: 1px solid #eee;">
                        <h4 style="margin: 0 0 1rem 0; color: #2c3e50;">Quick Actions</h4>
                        <div style="display: grid; gap: 0.5rem;">
                            <a href="orders.php" class="btn btn-outline" style="width: 100%; justify-content: flex-start;">
                                <i class="fas fa-box"></i>
                                View Orders
                            </a>
                            <a href="cart.php" class="btn btn-outline" style="width: 100%; justify-content: flex-start;">
                                <i class="fas fa-shopping-cart"></i>
                                View Cart
                            </a>
                            <a href="products.php" class="btn btn-outline" style="width: 100%; justify-content: flex-start;">
                                <i class="fas fa-pills"></i>
                                Browse Products
                            </a>
                        </div>
                    </div>
                </aside>

                <!-- Main Profile Content -->
                <div class="profile-content">
                    <!-- Profile Form -->
                    <div class="profile-section" style="background: white; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); margin-bottom: 2rem;">
                        <div style="padding: 1.5rem; border-bottom: 1px solid #eee;">
                            <h3 style="margin: 0; color: #2c3e50;">Profile Information</h3>
                            <p style="color: #666; margin: 0.5rem 0 0 0; font-size: 0.9rem;">Update your personal information and contact details</p>
                        </div>
                        
                        <div style="padding: 2rem;">
                            <?php if ($error): ?>
                                <div class="alert alert-error">
                                    <i class="fas fa-exclamation-circle"></i>
                                    <?php echo htmlspecialchars($error); ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($success): ?>
                                <div class="alert alert-success">
                                    <i class="fas fa-check-circle"></i>
                                    <?php echo htmlspecialchars($success); ?>
                                </div>
                            <?php endif; ?>

                            <form method="POST" data-validate>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                                    <div class="form-group">
                                        <label for="first_name">
                                            <i class="fas fa-user"></i>
                                            First Name *
                                        </label>
                                        <input type="text" 
                                               id="first_name" 
                                               name="first_name" 
                                               required 
                                               value="<?php echo htmlspecialchars($user_data['first_name']); ?>">
                                    </div>

                                    <div class="form-group">
                                        <label for="last_name">
                                            <i class="fas fa-user"></i>
                                            Last Name *
                                        </label>
                                        <input type="text" 
                                               id="last_name" 
                                               name="last_name" 
                                               required 
                                               value="<?php echo htmlspecialchars($user_data['last_name']); ?>">
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="email">
                                        <i class="fas fa-envelope"></i>
                                        Email Address *
                                    </label>
                                    <input type="email" 
                                           id="email" 
                                           name="email" 
                                           required 
                                           value="<?php echo htmlspecialchars($user_data['email']); ?>">
                                </div>

                                <div class="form-group">
                                    <label for="phone">
                                        <i class="fas fa-phone"></i>
                                        Phone Number
                                    </label>
                                    <input type="tel" 
                                           id="phone" 
                                           name="phone" 
                                           value="<?php echo htmlspecialchars($user_data['phone']); ?>">
                                </div>

                                <div class="form-group">
                                    <label for="address">
                                        <i class="fas fa-map-marker-alt"></i>
                                        Address
                                    </label>
                                    <textarea id="address" 
                                              name="address" 
                                              rows="3"><?php echo htmlspecialchars($user_data['address']); ?></textarea>
                                </div>

                                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem;">
                                    <div class="form-group">
                                        <label for="city">
                                            <i class="fas fa-city"></i>
                                            City
                                        </label>
                                        <input type="text" 
                                               id="city" 
                                               name="city" 
                                               value="<?php echo htmlspecialchars($user_data['city']); ?>">
                                    </div>

                                    <div class="form-group">
                                        <label for="state">
                                            <i class="fas fa-flag"></i>
                                            State
                                        </label>
                                        <input type="text" 
                                               id="state" 
                                               name="state" 
                                               value="<?php echo htmlspecialchars($user_data['state']); ?>">
                                    </div>

                                    <div class="form-group">
                                        <label for="zip_code">
                                            <i class="fas fa-mail-bulk"></i>
                                            ZIP Code
                                        </label>
                                        <input type="text" 
                                               id="zip_code" 
                                               name="zip_code" 
                                               value="<?php echo htmlspecialchars($user_data['zip_code']); ?>">
                                    </div>
                                </div>

                                <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save"></i>
                                        Update Profile
                                    </button>
                                    <a href="change_password.php" class="btn btn-outline">
                                        <i class="fas fa-key"></i>
                                        Change Password
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Recent Orders -->
                    <div class="profile-section" style="background: white; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); margin-bottom: 2rem;">
                        <div style="padding: 1.5rem; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <h3 style="margin: 0; color: #2c3e50;">Recent Orders</h3>
                                <p style="color: #666; margin: 0.5rem 0 0 0; font-size: 0.9rem;">Your latest purchases</p>
                            </div>
                            <a href="orders.php" class="btn btn-outline">View All</a>
                        </div>
                        
                        <div style="padding: 1.5rem;">
                            <?php if (empty($recent_orders)): ?>
                                <div style="text-align: center; padding: 2rem; color: #666;">
                                    <i class="fas fa-shopping-bag" style="font-size: 3rem; margin-bottom: 1rem; color: #bdc3c7;"></i>
                                    <p>No orders yet</p>
                                    <a href="products.php" class="btn btn-primary">Start Shopping</a>
                                </div>
                            <?php else: ?>
                                <div style="display: grid; gap: 1rem;">
                                    <?php foreach ($recent_orders as $order): ?>
                                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 1rem; border: 1px solid #eee; border-radius: 5px;">
                                            <div>
                                                <div style="font-weight: bold; color: #2c3e50; margin-bottom: 0.25rem;">
                                                    Order #<?php echo $order['order_id']; ?>
                                                </div>
                                                <div style="color: #666; font-size: 0.9rem;">
                                                    <?php echo date('M d, Y', strtotime($order['order_date'])); ?> • 
                                                    <?php echo $order['item_count']; ?> item(s)
                                                </div>
                                            </div>
                                            <div style="text-align: right;">
                                                <div style="font-weight: bold; color: #e74c3c; margin-bottom: 0.25rem;">
                                                    <?php echo formatPrice($order['total_amount']); ?>
                                                </div>
                                                <div style="font-size: 0.8rem; color: #666; text-transform: capitalize;">
                                                    <?php echo $order['order_status']; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Search History -->
                    <?php if (!empty($search_history)): ?>
                        <div class="profile-section" style="background: white; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                            <div style="padding: 1.5rem; border-bottom: 1px solid #eee;">
                                <h3 style="margin: 0; color: #2c3e50;">Recent Searches</h3>
                                <p style="color: #666; margin: 0.5rem 0 0 0; font-size: 0.9rem;">Your recent product searches</p>
                            </div>
                            
                            <div style="padding: 1.5rem;">
                                <div style="display: grid; gap: 0.5rem;">
                                    <?php foreach ($search_history as $search): ?>
                                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.5rem 0;">
                                            <a href="products.php?q=<?php echo urlencode($search['search_term']); ?>" 
                                               style="color: #3498db; text-decoration: none; flex: 1;">
                                                <i class="fas fa-search" style="margin-right: 0.5rem; color: #666;"></i>
                                                <?php echo htmlspecialchars($search['search_term']); ?>
                                            </a>
                                            <div style="color: #666; font-size: 0.8rem;">
                                                <?php echo $search['results_count']; ?> results • 
                                                <?php echo date('M d', strtotime($search['search_date'])); ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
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
</body>
</html>
