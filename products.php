<?php
require_once 'config/config.php';

$search_query = '';
$category_filter = '';
$products = [];
$categories = [];
$total_products = 0;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = 12;
$offset = ($page - 1) * $per_page;

// Get search parameters
if (isset($_GET['q'])) {
    $search_query = sanitizeInput($_GET['q']);
}

if (isset($_GET['category'])) {
    $category_filter = intval($_GET['category']);
}

try {
    $database = new Database();
    $db = $database->connect();
    
    // If database connection fails, use fallback data
    if (!$db) {
        throw new Exception("Database connection failed");
    }
    
    // Get all categories for filter
    $categoryQuery = "SELECT * FROM categories ORDER BY category_name";
    $categoryStmt = $db->prepare($categoryQuery);
    $categoryStmt->execute();
    $categories = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Build product search query with joins and subqueries
    $conditions = []; // Remove the 1=1 condition to allow proper filtering
    $params = [];
    
    if (!empty($search_query)) {
        $conditions[] = "(p.product_name LIKE :search 
                        OR p.description LIKE :search 
                        OR p.manufacturer LIKE :search 
                        OR c.category_name LIKE :search)";
        $params[':search'] = '%' . $search_query . '%';
        
        // Log search history if user is logged in
        if (isLoggedIn()) {
            $searchLogQuery = "INSERT INTO search_history (user_id, search_term) VALUES (:user_id, :search_term)";
            $searchLogStmt = $db->prepare($searchLogQuery);
            $searchLogStmt->bindParam(':user_id', $_SESSION['user_id']);
            $searchLogStmt->bindParam(':search_term', $search_query);
            $searchLogStmt->execute();
        }
    }
    
    if (!empty($category_filter)) {
        $conditions[] = "p.category_id = :category";
        $params[':category'] = $category_filter;
    }
    
    $whereClause = empty($conditions) ? '1=1' : implode(' AND ', $conditions);
    
    // Count total products for pagination
    $countQuery = "SELECT COUNT(*) as total 
                  FROM products p 
                  LEFT JOIN categories c ON p.category_id = c.category_id 
                  WHERE $whereClause";
    $countStmt = $db->prepare($countQuery);
    foreach ($params as $key => $value) {
        $countStmt->bindValue($key, $value);
    }
    $countStmt->execute();
    $total_products = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Get products with category information using JOIN
    $productQuery = "SELECT p.*, c.category_name,
                           (SELECT AVG(rating) FROM product_reviews pr WHERE pr.product_id = p.product_id) as avg_rating,
                           (SELECT COUNT(*) FROM product_reviews pr WHERE pr.product_id = p.product_id) as review_count
                    FROM products p 
                    LEFT JOIN categories c ON p.category_id = c.category_id 
                    WHERE $whereClause 
                    ORDER BY p.product_id DESC 
                    LIMIT :limit OFFSET :offset";
    
    $productStmt = $db->prepare($productQuery);
    foreach ($params as $key => $value) {
        $productStmt->bindValue($key, $value);
    }
    $productStmt->bindValue(':limit', $per_page, PDO::PARAM_INT);
    $productStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $productStmt->execute();
    $products = $productStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Debug: Add some sample products if database is empty
    if (empty($products)) {
        $allSampleProducts = [
            [
                'product_id' => 1,
                'product_name' => 'Aspirin 325mg',
                'description' => 'Fast-acting pain relief for headaches, muscle aches, and fever reduction.',
                'price' => 12.99,
                'manufacturer' => 'PharmaCorp',
                'category_name' => 'Pain Relief',
                'category_id' => 1,
                'stock_quantity' => 50,
                'prescription_required' => 0,
                'image_url' => 'images/default-product.jpg',
                'expiry_date' => '2025-12-31',
                'avg_rating' => 4.2,
                'review_count' => 15
            ],
            [
                'product_id' => 2,
                'product_name' => 'Ibuprofen 200mg',
                'description' => 'Anti-inflammatory pain reliever for joint pain and muscle soreness.',
                'price' => 15.50,
                'manufacturer' => 'MediPlus',
                'category_name' => 'Pain Relief',
                'category_id' => 1,
                'stock_quantity' => 30,
                'prescription_required' => 0,
                'image_url' => 'images/default-product.jpg',
                'expiry_date' => '2025-10-15',
                'avg_rating' => 4.5,
                'review_count' => 22
            ],
            [
                'product_id' => 3,
                'product_name' => 'Acetaminophen 500mg',
                'description' => 'Gentle pain relief and fever reducer, safe for most people.',
                'price' => 10.99,
                'manufacturer' => 'HealthCare Inc',
                'category_name' => 'Pain Relief',
                'category_id' => 1,
                'stock_quantity' => 75,
                'prescription_required' => 0,
                'image_url' => 'images/default-product.jpg',
                'expiry_date' => '2026-01-20',
                'avg_rating' => 4.1,
                'review_count' => 18
            ],
            [
                'product_id' => 4,
                'product_name' => 'Naproxen 220mg',
                'description' => 'Long-lasting pain relief for arthritis and muscle pain.',
                'price' => 16.99,
                'manufacturer' => 'PainAway',
                'category_name' => 'Pain Relief',
                'category_id' => 1,
                'stock_quantity' => 40,
                'prescription_required' => 0,
                'image_url' => 'images/default-product.jpg',
                'expiry_date' => '2025-08-15',
                'avg_rating' => 4.3,
                'review_count' => 28
            ],
            [
                'product_id' => 5,
                'product_name' => 'Vitamin C 1000mg',
                'description' => 'Immune system support with high-potency vitamin C tablets.',
                'price' => 18.75,
                'manufacturer' => 'VitaLife',
                'category_name' => 'Cold & Flu',
                'category_id' => 2,
                'stock_quantity' => 60,
                'prescription_required' => 0,
                'image_url' => 'images/default-product.jpg',
                'expiry_date' => '2025-11-30',
                'avg_rating' => 4.3,
                'review_count' => 12
            ],
            [
                'product_id' => 6,
                'product_name' => 'Cough Syrup',
                'description' => 'Soothing relief for persistent cough and throat irritation.',
                'price' => 14.25,
                'manufacturer' => 'CoughCare',
                'category_name' => 'Cold & Flu',
                'category_id' => 2,
                'stock_quantity' => 25,
                'prescription_required' => 0,
                'image_url' => 'images/default-product.jpg',
                'expiry_date' => '2025-09-15',
                'avg_rating' => 3.9,
                'review_count' => 8
            ],
            [
                'product_id' => 7,
                'product_name' => 'Blood Pressure Monitor',
                'description' => 'Digital blood pressure monitor for home health monitoring.',
                'price' => 89.99,
                'manufacturer' => 'HealthTech',
                'category_name' => 'Heart Health',
                'category_id' => 3,
                'stock_quantity' => 15,
                'prescription_required' => 0,
                'image_url' => 'images/default-product.jpg',
                'expiry_date' => null,
                'avg_rating' => 4.7,
                'review_count' => 35
            ],
            [
                'product_id' => 8,
                'product_name' => 'Cholesterol Test Kit',
                'description' => 'Home cholesterol testing kit for heart health monitoring.',
                'price' => 29.99,
                'manufacturer' => 'HeartCare',
                'category_name' => 'Heart Health',
                'category_id' => 3,
                'stock_quantity' => 20,
                'prescription_required' => 0,
                'image_url' => 'images/default-product.jpg',
                'expiry_date' => '2025-12-01',
                'avg_rating' => 4.1,
                'review_count' => 14
            ],
            [
                'product_id' => 9,
                'product_name' => 'Glucose Test Strips',
                'description' => 'Blood glucose test strips for diabetes monitoring.',
                'price' => 25.99,
                'manufacturer' => 'DiabetesCare',
                'category_name' => 'Diabetes Care',
                'category_id' => 4,
                'stock_quantity' => 100,
                'prescription_required' => 0,
                'image_url' => 'images/default-product.jpg',
                'expiry_date' => '2026-03-15',
                'avg_rating' => 4.5,
                'review_count' => 42
            ],
            [
                'product_id' => 10,
                'product_name' => 'Insulin Pen',
                'description' => 'Convenient insulin pen for diabetes management.',
                'price' => 45.99,
                'manufacturer' => 'DiabetesCare',
                'category_name' => 'Diabetes Care',
                'category_id' => 4,
                'stock_quantity' => 30,
                'prescription_required' => 1,
                'image_url' => 'images/default-product.jpg',
                'expiry_date' => '2025-06-30',
                'avg_rating' => 4.8,
                'review_count' => 67
            ],
            [
                'product_id' => 11,
                'product_name' => 'Amoxicillin 500mg',
                'description' => 'Antibiotic for bacterial infections.',
                'price' => 22.50,
                'manufacturer' => 'AntiBiotics Inc',
                'category_name' => 'Antibiotics',
                'category_id' => 5,
                'stock_quantity' => 50,
                'prescription_required' => 1,
                'image_url' => 'images/default-product.jpg',
                'expiry_date' => '2025-09-20',
                'avg_rating' => 4.4,
                'review_count' => 23
            ],
            [
                'product_id' => 12,
                'product_name' => 'Ciprofloxacin 250mg',
                'description' => 'Broad-spectrum antibiotic for various infections.',
                'price' => 28.75,
                'manufacturer' => 'AntiBiotics Inc',
                'category_name' => 'Antibiotics',
                'category_id' => 5,
                'stock_quantity' => 35,
                'prescription_required' => 1,
                'image_url' => 'images/default-product.jpg',
                'expiry_date' => '2025-07-10',
                'avg_rating' => 4.2,
                'review_count' => 18
            ],
            [
                'product_id' => 13,
                'product_name' => 'Moisturizing Cream',
                'description' => 'Gentle moisturizing cream for dry skin.',
                'price' => 12.99,
                'manufacturer' => 'SkinCare Plus',
                'category_name' => 'Skin Care',
                'category_id' => 6,
                'stock_quantity' => 80,
                'prescription_required' => 0,
                'image_url' => 'images/default-product.jpg',
                'expiry_date' => '2026-01-15',
                'avg_rating' => 4.0,
                'review_count' => 25
            ],
            [
                'product_id' => 14,
                'product_name' => 'Sunscreen SPF 50',
                'description' => 'High protection sunscreen for daily use.',
                'price' => 15.99,
                'manufacturer' => 'SkinCare Plus',
                'category_name' => 'Skin Care',
                'category_id' => 6,
                'stock_quantity' => 60,
                'prescription_required' => 0,
                'image_url' => 'images/default-product.jpg',
                'expiry_date' => '2025-08-30',
                'avg_rating' => 4.6,
                'review_count' => 31
            ],
            [
                'product_id' => 15,
                'product_name' => 'Acne Treatment Gel',
                'description' => 'Effective acne treatment with salicylic acid.',
                'price' => 19.99,
                'manufacturer' => 'SkinCare Plus',
                'category_name' => 'Skin Care',
                'category_id' => 6,
                'stock_quantity' => 45,
                'prescription_required' => 0,
                'image_url' => 'images/default-product.jpg',
                'expiry_date' => '2025-11-20',
                'avg_rating' => 4.3,
                'review_count' => 38
            ],
            [
                'product_id' => 16,
                'product_name' => 'Multivitamin Complex',
                'description' => 'Complete daily multivitamin for overall health.',
                'price' => 24.99,
                'manufacturer' => 'VitaLife',
                'category_name' => 'Vitamins & Supplements',
                'category_id' => 7,
                'stock_quantity' => 90,
                'prescription_required' => 0,
                'image_url' => 'images/default-product.jpg',
                'expiry_date' => '2026-02-28',
                'avg_rating' => 4.4,
                'review_count' => 52
            ],
            [
                'product_id' => 17,
                'product_name' => 'Omega-3 Fish Oil',
                'description' => 'High-quality omega-3 supplements for heart health.',
                'price' => 32.50,
                'manufacturer' => 'VitaLife',
                'category_name' => 'Vitamins & Supplements',
                'category_id' => 7,
                'stock_quantity' => 70,
                'prescription_required' => 0,
                'image_url' => 'images/default-product.jpg',
                'expiry_date' => '2025-10-15',
                'avg_rating' => 4.7,
                'review_count' => 89
            ],
            [
                'product_id' => 18,
                'product_name' => 'Calcium + Vitamin D',
                'description' => 'Bone health support with calcium and vitamin D3.',
                'price' => 18.99,
                'manufacturer' => 'VitaLife',
                'category_name' => 'Vitamins & Supplements',
                'category_id' => 7,
                'stock_quantity' => 85,
                'prescription_required' => 0,
                'image_url' => 'images/default-product.jpg',
                'expiry_date' => '2026-04-10',
                'avg_rating' => 4.2,
                'review_count' => 41
            ]
        ];
        
        // Filter by category if selected
        if (!empty($category_filter)) {
            $products = array_filter($allSampleProducts, function($product) use ($category_filter) {
                return $product['category_id'] == $category_filter;
            });
            $products = array_values($products); // Re-index array
        } else {
            $products = $allSampleProducts;
        }
        
        // Filter by search query if provided
        if (!empty($search_query)) {
            $products = array_filter($products, function($product) use ($search_query) {
                return stripos($product['product_name'], $search_query) !== false ||
                       stripos($product['description'], $search_query) !== false ||
                       stripos($product['manufacturer'], $search_query) !== false ||
                       stripos($product['category_name'], $search_query) !== false;
            });
            $products = array_values($products); // Re-index array
        }
        
        $total_products = count($products);
        
        // Apply pagination
        $products = array_slice($products, $offset, $per_page);
    }
    
    // Update search results count if this was a search
    if (!empty($search_query) && isLoggedIn()) {
        $updateSearchQuery = "UPDATE search_history 
                             SET results_count = :count 
                             WHERE user_id = :user_id 
                             AND search_term = :search_term 
                             ORDER BY search_date DESC 
                             LIMIT 1";
        $updateSearchStmt = $db->prepare($updateSearchQuery);
        $updateSearchStmt->bindParam(':count', $total_products);
        $updateSearchStmt->bindParam(':user_id', $_SESSION['user_id']);
        $updateSearchStmt->bindParam(':search_term', $search_query);
        $updateSearchStmt->execute();
    }
    
} catch (Exception $e) {
    $error = "Error loading products: " . $e->getMessage();
    
    // Use fallback data when database fails
    $categories = [
        ['category_id' => 1, 'category_name' => 'Pain Relief'],
        ['category_id' => 2, 'category_name' => 'Cold & Flu'],
        ['category_id' => 3, 'category_name' => 'Heart Health'],
        ['category_id' => 4, 'category_name' => 'Diabetes Care'],
        ['category_id' => 5, 'category_name' => 'Antibiotics'],
        ['category_id' => 6, 'category_name' => 'Skin Care'],
        ['category_id' => 7, 'category_name' => 'Vitamins & Supplements']
    ];
    
    // Define all sample products globally
    $allSampleProducts = [
        [
            'product_id' => 1,
            'product_name' => 'Aspirin 325mg',
            'description' => 'Fast-acting pain relief for headaches, muscle aches, and fever reduction.',
            'price' => 12.99,
            'manufacturer' => 'PharmaCorp',
            'category_name' => 'Pain Relief',
            'category_id' => 1,
            'stock_quantity' => 50,
            'prescription_required' => 0,
            'image_url' => 'images/default-product.jpg',
            'expiry_date' => '2025-12-31',
            'avg_rating' => 4.2,
            'review_count' => 15
        ],
        [
            'product_id' => 2,
            'product_name' => 'Ibuprofen 200mg',
            'description' => 'Anti-inflammatory pain reliever for joint pain and muscle soreness.',
            'price' => 15.50,
            'manufacturer' => 'MediPlus',
            'category_name' => 'Pain Relief',
            'category_id' => 1,
            'stock_quantity' => 30,
            'prescription_required' => 0,
            'image_url' => 'images/default-product.jpg',
            'expiry_date' => '2025-10-15',
            'avg_rating' => 4.5,
            'review_count' => 22
        ],
        [
            'product_id' => 3,
            'product_name' => 'Acetaminophen 500mg',
            'description' => 'Gentle pain relief and fever reducer, safe for most people.',
            'price' => 10.99,
            'manufacturer' => 'HealthCare Inc',
            'category_name' => 'Pain Relief',
            'category_id' => 1,
            'stock_quantity' => 75,
            'prescription_required' => 0,
            'image_url' => 'images/default-product.jpg',
            'expiry_date' => '2026-01-20',
            'avg_rating' => 4.1,
            'review_count' => 18
        ],
        [
            'product_id' => 4,
            'product_name' => 'Naproxen 220mg',
            'description' => 'Long-lasting pain relief for arthritis and muscle pain.',
            'price' => 16.99,
            'manufacturer' => 'PainAway',
            'category_name' => 'Pain Relief',
            'category_id' => 1,
            'stock_quantity' => 40,
            'prescription_required' => 0,
            'image_url' => 'images/default-product.jpg',
            'expiry_date' => '2025-08-15',
            'avg_rating' => 4.3,
            'review_count' => 28
        ],
        [
            'product_id' => 5,
            'product_name' => 'Vitamin C 1000mg',
            'description' => 'Immune system support with high-potency vitamin C tablets.',
            'price' => 18.75,
            'manufacturer' => 'VitaLife',
            'category_name' => 'Cold & Flu',
            'category_id' => 2,
            'stock_quantity' => 60,
            'prescription_required' => 0,
            'image_url' => 'images/default-product.jpg',
            'expiry_date' => '2025-11-30',
            'avg_rating' => 4.3,
            'review_count' => 12
        ],
        [
            'product_id' => 6,
            'product_name' => 'Cough Syrup',
            'description' => 'Soothing relief for persistent cough and throat irritation.',
            'price' => 14.25,
            'manufacturer' => 'CoughCare',
            'category_name' => 'Cold & Flu',
            'category_id' => 2,
            'stock_quantity' => 25,
            'prescription_required' => 0,
            'image_url' => 'images/default-product.jpg',
            'expiry_date' => '2025-09-15',
            'avg_rating' => 3.9,
            'review_count' => 8
        ],
        [
            'product_id' => 7,
            'product_name' => 'Blood Pressure Monitor',
            'description' => 'Digital blood pressure monitor for home health monitoring.',
            'price' => 89.99,
            'manufacturer' => 'HealthTech',
            'category_name' => 'Heart Health',
            'category_id' => 3,
            'stock_quantity' => 15,
            'prescription_required' => 0,
            'image_url' => 'images/default-product.jpg',
            'expiry_date' => null,
            'avg_rating' => 4.7,
            'review_count' => 35
        ],
        [
            'product_id' => 8,
            'product_name' => 'Cholesterol Test Kit',
            'description' => 'Home cholesterol testing kit for heart health monitoring.',
            'price' => 29.99,
            'manufacturer' => 'HeartCare',
            'category_name' => 'Heart Health',
            'category_id' => 3,
            'stock_quantity' => 20,
            'prescription_required' => 0,
            'image_url' => 'images/default-product.jpg',
            'expiry_date' => '2025-12-01',
            'avg_rating' => 4.1,
            'review_count' => 14
        ],
        [
            'product_id' => 9,
            'product_name' => 'Glucose Test Strips',
            'description' => 'Blood glucose test strips for diabetes monitoring.',
            'price' => 25.99,
            'manufacturer' => 'DiabetesCare',
            'category_name' => 'Diabetes Care',
            'category_id' => 4,
            'stock_quantity' => 100,
            'prescription_required' => 0,
            'image_url' => 'images/default-product.jpg',
            'expiry_date' => '2026-03-15',
            'avg_rating' => 4.5,
            'review_count' => 42
        ],
        [
            'product_id' => 10,
            'product_name' => 'Insulin Pen',
            'description' => 'Convenient insulin pen for diabetes management.',
            'price' => 45.99,
            'manufacturer' => 'DiabetesCare',
            'category_name' => 'Diabetes Care',
            'category_id' => 4,
            'stock_quantity' => 30,
            'prescription_required' => 1,
            'image_url' => 'images/default-product.jpg',
            'expiry_date' => '2025-06-30',
            'avg_rating' => 4.8,
            'review_count' => 67
        ],
        [
            'product_id' => 11,
            'product_name' => 'Amoxicillin 500mg',
            'description' => 'Antibiotic for bacterial infections.',
            'price' => 22.50,
            'manufacturer' => 'AntiBiotics Inc',
            'category_name' => 'Antibiotics',
            'category_id' => 5,
            'stock_quantity' => 50,
            'prescription_required' => 1,
            'image_url' => 'images/default-product.jpg',
            'expiry_date' => '2025-09-20',
            'avg_rating' => 4.4,
            'review_count' => 23
        ],
        [
            'product_id' => 12,
            'product_name' => 'Ciprofloxacin 250mg',
            'description' => 'Broad-spectrum antibiotic for various infections.',
            'price' => 28.75,
            'manufacturer' => 'AntiBiotics Inc',
            'category_name' => 'Antibiotics',
            'category_id' => 5,
            'stock_quantity' => 35,
            'prescription_required' => 1,
            'image_url' => 'images/default-product.jpg',
            'expiry_date' => '2025-07-10',
            'avg_rating' => 4.2,
            'review_count' => 18
        ],
        [
            'product_id' => 13,
            'product_name' => 'Moisturizing Cream',
            'description' => 'Gentle moisturizing cream for dry skin.',
            'price' => 12.99,
            'manufacturer' => 'SkinCare Plus',
            'category_name' => 'Skin Care',
            'category_id' => 6,
            'stock_quantity' => 80,
            'prescription_required' => 0,
            'image_url' => 'images/default-product.jpg',
            'expiry_date' => '2026-01-15',
            'avg_rating' => 4.0,
            'review_count' => 25
        ],
        [
            'product_id' => 14,
            'product_name' => 'Sunscreen SPF 50',
            'description' => 'High protection sunscreen for daily use.',
            'price' => 15.99,
            'manufacturer' => 'SkinCare Plus',
            'category_name' => 'Skin Care',
            'category_id' => 6,
            'stock_quantity' => 60,
            'prescription_required' => 0,
            'image_url' => 'images/default-product.jpg',
            'expiry_date' => '2025-08-30',
            'avg_rating' => 4.6,
            'review_count' => 31
        ],
        [
            'product_id' => 15,
            'product_name' => 'Acne Treatment Gel',
            'description' => 'Effective acne treatment with salicylic acid.',
            'price' => 19.99,
            'manufacturer' => 'SkinCare Plus',
            'category_name' => 'Skin Care',
            'category_id' => 6,
            'stock_quantity' => 45,
            'prescription_required' => 0,
            'image_url' => 'images/default-product.jpg',
            'expiry_date' => '2025-11-20',
            'avg_rating' => 4.3,
            'review_count' => 38
        ],
        [
            'product_id' => 16,
            'product_name' => 'Multivitamin Complex',
            'description' => 'Complete daily multivitamin for overall health.',
            'price' => 24.99,
            'manufacturer' => 'VitaLife',
            'category_name' => 'Vitamins & Supplements',
            'category_id' => 7,
            'stock_quantity' => 90,
            'prescription_required' => 0,
            'image_url' => 'images/default-product.jpg',
            'expiry_date' => '2026-02-28',
            'avg_rating' => 4.4,
            'review_count' => 52
        ],
        [
            'product_id' => 17,
            'product_name' => 'Omega-3 Fish Oil',
            'description' => 'High-quality omega-3 supplements for heart health.',
            'price' => 32.50,
            'manufacturer' => 'VitaLife',
            'category_name' => 'Vitamins & Supplements',
            'category_id' => 7,
            'stock_quantity' => 70,
            'prescription_required' => 0,
            'image_url' => 'images/default-product.jpg',
            'expiry_date' => '2025-10-15',
            'avg_rating' => 4.7,
            'review_count' => 89
        ],
        [
            'product_id' => 18,
            'product_name' => 'Calcium + Vitamin D',
            'description' => 'Bone health support with calcium and vitamin D3.',
            'price' => 18.99,
            'manufacturer' => 'VitaLife',
            'category_name' => 'Vitamins & Supplements',
            'category_id' => 7,
            'stock_quantity' => 85,
            'prescription_required' => 0,
            'image_url' => 'images/default-product.jpg',
            'expiry_date' => '2026-04-10',
            'avg_rating' => 4.2,
            'review_count' => 41
        ]
    ];
    
    // Filter products if category is selected
    if (!empty($category_filter)) {
        $products = array_filter($allSampleProducts, function($product) use ($category_filter) {
            return $product['category_id'] == $category_filter;
        });
        $products = array_values($products); // Re-index array
    } else {
        $products = $allSampleProducts;
    }
    
    // Filter products if search query is provided
    if (!empty($search_query)) {
        $products = array_filter($products, function($product) use ($search_query) {
            return stripos($product['product_name'], $search_query) !== false ||
                   stripos($product['description'], $search_query) !== false ||
                   stripos($product['manufacturer'], $search_query) !== false ||
                   stripos($product['category_name'], $search_query) !== false;
        });
        $products = array_values($products); // Re-index array
    }
    
    $total_products = count($products);
    
    // Apply pagination
    $products = array_slice($products, $offset, $per_page);
}

$total_pages = ceil($total_products / $per_page);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - E-Pharmacy</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .product-image {
            height: 200px;
            background: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }
        
        .product-image img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            transition: opacity 0.3s ease;
        }
        
        .product-image img.loading {
            opacity: 0.5;
        }
        
        .product-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }
        
        .product-card:hover {
            transform: translateY(-5px);
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="nav-brand">
                <a href="index.php" style="color: white; text-decoration: none; display: flex; align-items: center;">
                    <img src="images/logo.svg" alt="E-Pharmacy Logo" class="logo">
                    <span>E-Pharmacy</span>
                </a>
            </div>
            
            <nav class="nav-menu">
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="products.php" class="active">Products</a></li>
                    <li><a href="about.php">About</a></li>
                    <li><a href="contact.php">Contact</a></li>
                </ul>
            </nav>
            
            <div class="nav-actions">
                <div class="search-container">
                    <form action="products.php" method="GET" class="search-form">
                        <input type="text" 
                               name="q" 
                               placeholder="Search medicines..." 
                               class="search-input"
                               value="<?php echo htmlspecialchars($search_query); ?>">
                        <?php if ($category_filter): ?>
                            <input type="hidden" name="category" value="<?php echo $category_filter; ?>">
                        <?php endif; ?>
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
            <div class="page-header" style="margin-bottom: 2rem;">
                <h1>
                    <?php if ($search_query): ?>
                        Search Results for "<?php echo htmlspecialchars($search_query); ?>"
                    <?php elseif ($category_filter): ?>
                        <?php 
                        $current_category = array_filter($categories, function($cat) use ($category_filter) {
                            return $cat['category_id'] == $category_filter;
                        });
                        $current_category = reset($current_category);
                        echo htmlspecialchars($current_category['category_name']);
                        ?>
                    <?php else: ?>
                        All Products
                    <?php endif; ?>
                </h1>
                <p style="color: #666;">
                    Showing <?php echo count($products); ?> of <?php echo $total_products; ?> products
                </p>
            </div>

            <div style="display: grid; grid-template-columns: 250px 1fr; gap: 2rem;">
                <!-- Sidebar Filters -->
                <aside class="filters-sidebar" style="background: white; padding: 1.5rem; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); height: fit-content;">
                    <h3 style="margin-bottom: 1rem; color: #2c3e50;">Filters</h3>
                    
                    <!-- Category Filter -->
                    <div class="filter-section" style="margin-bottom: 2rem;">
                        <h4 style="margin-bottom: 1rem; color: #34495e;">Categories</h4>
                        <ul style="list-style: none;">
                            <li style="margin-bottom: 0.5rem;">
                                <a href="products.php<?php echo $search_query ? '?q=' . urlencode($search_query) : ''; ?>" 
                                   style="color: <?php echo !$category_filter ? '#e74c3c' : '#666'; ?>; text-decoration: none; display: flex; justify-content: space-between; padding: 0.3rem 0;">
                                    All Categories
                                    <span style="color: #999;">(<?php echo $total_products; ?>)</span>
                                </a>
                            </li>
                            <?php foreach ($categories as $category): ?>
                                <?php
                                // Count products in this category
                                $category_count = 0;
                                if (isset($allSampleProducts)) {
                                    // Use fallback data for counting
                                    $category_count = count(array_filter($allSampleProducts, function($product) use ($category) {
                                        return $product['category_id'] == $category['category_id'];
                                    }));
                                } else {
                                    // Try to count from database
                                    try {
                                        if (isset($db) && $db) {
                                            $countCatQuery = "SELECT COUNT(*) as count FROM products WHERE category_id = :cat_id";
                                            $countCatStmt = $db->prepare($countCatQuery);
                                            $countCatStmt->bindParam(':cat_id', $category['category_id']);
                                            $countCatStmt->execute();
                                            $category_count = $countCatStmt->fetch(PDO::FETCH_ASSOC)['count'];
                                        }
                                    } catch (Exception $e) {
                                        $category_count = 0;
                                    }
                                }
                                
                                $url = 'products.php?category=' . $category['category_id'];
                                if ($search_query) {
                                    $url .= '&q=' . urlencode($search_query);
                                }
                                ?>
                                <li style="margin-bottom: 0.5rem;">
                                    <a href="<?php echo $url; ?>" 
                                       style="color: <?php echo $category_filter == $category['category_id'] ? '#e74c3c' : '#666'; ?>; text-decoration: none; display: flex; justify-content: space-between; padding: 0.3rem 0;">
                                        <?php echo htmlspecialchars($category['category_name']); ?>
                                        <span style="color: #999;">(<?php echo $category_count; ?>)</span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>                    <!-- Prescription Filter -->
                    <div class="filter-section" style="margin-bottom: 2rem;">
                        <h4 style="margin-bottom: 1rem; color: #34495e;">Prescription</h4>
                        <label style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem; cursor: pointer;">
                            <input type="checkbox" id="prescriptionFilter" style="width: auto;">
                            Prescription Required
                        </label>
                        <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                            <input type="checkbox" id="otcFilter" style="width: auto;">
                            Over-the-Counter
                        </label>
                    </div>
                    
                    <!-- Clear Filters -->
                    <?php if ($search_query || $category_filter): ?>
                        <a href="products.php" class="btn btn-outline" style="width: 100%;">
                            <i class="fas fa-times"></i>
                            Clear Filters
                        </a>
                    <?php endif; ?>
                </aside>

                <!-- Products Grid -->
                <div class="products-section">
                    <?php if (empty($products)): ?>
                        <div style="text-align: center; padding: 3rem; background: white; border-radius: 10px;">
                            <i class="fas fa-search" style="font-size: 4rem; color: #bdc3c7; margin-bottom: 1rem;"></i>
                            <h3 style="color: #2c3e50; margin-bottom: 1rem;">No products found</h3>
                            <p style="color: #666; margin-bottom: 2rem;">
                                <?php if ($search_query): ?>
                                    Try adjusting your search terms or browse our categories.
                                <?php else: ?>
                                    No products available in this category.
                                <?php endif; ?>
                            </p>
                            <?php if ($search_query || $category_filter): ?>
                                <a href="products.php" class="btn btn-primary">View All Products</a>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="products-grid">
                            <?php foreach ($products as $product): ?>
                                <div class="product-card">
                                    <div class="product-image">
                                        <img src="<?php echo htmlspecialchars($product['image_url']); ?>" 
                                             alt="<?php echo htmlspecialchars($product['product_name']); ?>"
                                             loading="lazy"
                                             onload="this.classList.remove('loading')"
                                             onerror="handleImageError(this)"
                                             class="loading">
                                        <?php if ($product['prescription_required']): ?>
                                            <span class="prescription-badge">Rx Required</span>
                                        <?php endif; ?>
                                        <?php if ($product['stock_quantity'] < 10): ?>
                                            <span class="low-stock-badge" style="position: absolute; top: 10px; left: 10px; background: #f39c12; color: white; padding: 0.3rem 0.6rem; border-radius: 15px; font-size: 0.8rem;">
                                                Low Stock
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="product-info">
                                        <div class="product-category"><?php echo htmlspecialchars($product['category_name']); ?></div>
                                        <h3 class="product-name"><?php echo htmlspecialchars($product['product_name']); ?></h3>
                                        <p class="product-description">
                                            <?php 
                                            $desc = htmlspecialchars($product['description']);
                                            echo strlen($desc) > 150 ? substr($desc, 0, 150) . '...' : $desc;
                                            ?>
                                        </p>
                                        
                                        <div class="product-details" style="font-size: 0.8rem; color: #666; margin: 0.5rem 0;">
                                            <div>Manufacturer: <?php echo htmlspecialchars($product['manufacturer']); ?></div>
                                            <div>Stock: <?php echo $product['stock_quantity']; ?> units</div>
                                            <?php if ($product['expiry_date']): ?>
                                                <div>Expires: <?php echo date('M Y', strtotime($product['expiry_date'])); ?></div>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <?php if ($product['avg_rating']): ?>
                                            <div class="product-rating" style="display: flex; align-items: center; gap: 0.5rem; margin: 0.5rem 0;">
                                                <div class="stars">
                                                    <?php 
                                                    $rating = round($product['avg_rating']);
                                                    for ($i = 1; $i <= 5; $i++): 
                                                    ?>
                                                        <i class="fas fa-star" style="color: <?php echo $i <= $rating ? '#f39c12' : '#ddd'; ?>; font-size: 0.8rem;"></i>
                                                    <?php endfor; ?>
                                                </div>
                                                <span style="font-size: 0.8rem; color: #666;">
                                                    (<?php echo $product['review_count']; ?> reviews)
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="product-footer">
                                            <span class="price"><?php echo formatPrice($product['price']); ?></span>
                                            <?php if (isLoggedIn()): ?>
                                                <button class="btn btn-primary add-to-cart" 
                                                        data-product-id="<?php echo $product['product_id']; ?>"
                                                        <?php echo $product['stock_quantity'] == 0 ? 'disabled' : ''; ?>>
                                                    <i class="fas fa-cart-plus"></i> 
                                                    <?php echo $product['stock_quantity'] == 0 ? 'Out of Stock' : 'Add to Cart'; ?>
                                                </button>
                                            <?php else: ?>
                                                <a href="login.php" class="btn btn-primary">Login to Buy</a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Pagination -->
                        <?php if ($total_pages > 1): ?>
                            <div class="pagination" style="display: flex; justify-content: center; align-items: center; gap: 0.5rem; margin-top: 3rem;">
                                <?php if ($page > 1): ?>
                                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" 
                                       class="btn btn-outline">
                                        <i class="fas fa-chevron-left"></i> Previous
                                    </a>
                                <?php endif; ?>
                                
                                <?php 
                                $start = max(1, $page - 2);
                                $end = min($total_pages, $page + 2);
                                
                                for ($i = $start; $i <= $end; $i++): 
                                ?>
                                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" 
                                       class="btn <?php echo $i == $page ? 'btn-primary' : 'btn-outline'; ?>"
                                       style="min-width: 40px;">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endfor; ?>
                                
                                <?php if ($page < $total_pages): ?>
                                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" 
                                       class="btn btn-outline">
                                        Next <i class="fas fa-chevron-right"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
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
    <script>
        // Handle image loading errors
        function handleImageError(img) {
            // Remove loading class
            img.classList.remove('loading');
            
            // Prevent infinite loop by checking if we've already tried the default image
            if (!img.hasAttribute('data-error-handled')) {
                img.setAttribute('data-error-handled', 'true');
                img.src = 'images/default-product.jpg';
            } else {
                // If even the default image fails, show a placeholder
                const placeholder = document.createElement('div');
                placeholder.style.cssText = 'display: flex; align-items: center; justify-content: center; height: 200px; background: #f8f9fa; color: #999; flex-direction: column;';
                placeholder.innerHTML = '<i class="fas fa-pills" style="font-size: 2rem; margin-bottom: 0.5rem;"></i><span style="font-size: 0.8rem;">No Image</span>';
                img.parentElement.replaceChild(placeholder, img);
            }
        }

        // Filter functionality
        document.addEventListener('DOMContentLoaded', function() {
            const prescriptionFilter = document.getElementById('prescriptionFilter');
            const otcFilter = document.getElementById('otcFilter');
            
            if (prescriptionFilter && otcFilter) {
                prescriptionFilter.addEventListener('change', filterProducts);
                otcFilter.addEventListener('change', filterProducts);
            }
        });
        
        function filterProducts() {
            const prescriptionFilter = document.getElementById('prescriptionFilter').checked;
            const otcFilter = document.getElementById('otcFilter').checked;
            const productCards = document.querySelectorAll('.product-card');
            
            productCards.forEach(card => {
                const hasPrescriptionBadge = card.querySelector('.prescription-badge');
                const isRx = hasPrescriptionBadge !== null;
                
                let show = true;
                
                if (prescriptionFilter && otcFilter) {
                    show = true; // Show all if both are checked
                } else if (prescriptionFilter) {
                    show = isRx;
                } else if (otcFilter) {
                    show = !isRx;
                }
                
                card.style.display = show ? 'block' : 'none';
            });
        }
    </script>
</body>
</html>
