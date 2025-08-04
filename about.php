<?php
require_once 'config/config.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - E-Pharmacy</title>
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
                    <li><a href="about.php" class="active">About</a></li>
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

    <!-- About Content -->
    <section class="about-hero">
        <div class="container">
            <h1>About E-Pharmacy</h1>
            <p>Your trusted partner in health and wellness</p>
        </div>
    </section>

    <section class="about-content">
        <div class="container">
            <div class="about-grid">
                <div class="about-text">
                    <h2>Our Mission</h2>
                    <p>At E-Pharmacy, we are committed to providing safe, reliable, and affordable healthcare solutions to our customers. Our mission is to make quality medicines accessible to everyone, ensuring that healthcare is never compromised.</p>
                    
                    <h2>Why Choose Us?</h2>
                    <ul>
                        <li><i class="fas fa-check-circle"></i> Licensed and certified pharmacy</li>
                        <li><i class="fas fa-check-circle"></i> Quality medicines from trusted manufacturers</li>
                        <li><i class="fas fa-check-circle"></i> Fast and secure delivery</li>
                        <li><i class="fas fa-check-circle"></i> Professional pharmacist consultation</li>
                        <li><i class="fas fa-check-circle"></i> Competitive prices</li>
                        <li><i class="fas fa-check-circle"></i> 24/7 customer support</li>
                    </ul>
                </div>
                
                <div class="about-stats">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-content">
                            <h3>10,000+</h3>
                            <p>Happy Customers</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-pills"></i>
                        </div>
                        <div class="stat-content">
                            <h3>5,000+</h3>
                            <p>Medicines Available</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-truck"></i>
                        </div>
                        <div class="stat-content">
                            <h3>99%</h3>
                            <p>On-Time Delivery</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <div class="stat-content">
                            <h3>100%</h3>
                            <p>Secure & Safe</p>
                        </div>
                    </div>
                </div>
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
                    <p>Your trusted online pharmacy for all your healthcare needs. Quality medicines, fast delivery, and professional service.</p>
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
                        <li><a href="index.php">Home</a></li>
                        <li><a href="products.php">Products</a></li>
                        <li><a href="about.php">About Us</a></li>
                        <li><a href="contact.php">Contact</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Categories</h3>
                    <ul>
                        <li><a href="products.php?category=1">Pain Relief</a></li>
                        <li><a href="products.php?category=2">Antibiotics</a></li>
                        <li><a href="products.php?category=3">Vitamins</a></li>
                        <li><a href="products.php?category=4">Cold & Flu</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Contact Info</h3>
                    <div class="contact-info">
                        <p><i class="fas fa-map-marker-alt"></i> 123 Health Street, Medical City, MC 12345</p>
                        <p><i class="fas fa-phone"></i> +1 (555) 123-4567</p>
                        <p><i class="fas fa-envelope"></i> info@e-pharmacy.com</p>
                        <p><i class="fas fa-clock"></i> Mon-Sun: 24/7 Service</p>
                    </div>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; 2025 E-Pharmacy. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <style>
        .about-hero {
            background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%);
            color: white;
            padding: 4rem 0;
            text-align: center;
        }
        
        .about-hero h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        
        .about-content {
            padding: 4rem 0;
            background: white;
        }
        
        .about-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4rem;
            align-items: start;
        }
        
        .about-text h2 {
            color: #27ae60;
            margin: 2rem 0 1rem 0;
            font-size: 2rem;
        }
        
        .about-text ul {
            list-style: none;
            padding: 0;
        }
        
        .about-text li {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
        }
        
        .about-text li i {
            color: #27ae60;
        }
        
        .about-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }
        
        .stat-card {
            background: #f8f9fa;
            padding: 2rem;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .stat-icon i {
            font-size: 3rem;
            color: #27ae60;
            margin-bottom: 1rem;
        }
        
        .stat-content h3 {
            font-size: 2.5rem;
            color: #27ae60;
            margin-bottom: 0.5rem;
        }
        
        @media (max-width: 768px) {
            .about-grid {
                grid-template-columns: 1fr;
                gap: 2rem;
            }
            
            .about-stats {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <script src="js/script.js"></script>
</body>
</html>
