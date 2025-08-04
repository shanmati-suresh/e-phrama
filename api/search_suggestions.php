<?php
require_once '../config/config.php';

header('Content-Type: application/json');

$query = $_GET['q'] ?? '';

if (strlen($query) < 2) {
    echo json_encode(['success' => false, 'message' => 'Query too short']);
    exit();
}

try {
    $database = new Database();
    $db = $database->connect();
    
    // Search products with category information using JOIN
    $searchQuery = "SELECT DISTINCT p.product_name as name, c.category_name as category, p.product_id
                   FROM products p 
                   LEFT JOIN categories c ON p.category_id = c.category_id 
                   WHERE (p.product_name LIKE :query 
                          OR p.description LIKE :query 
                          OR p.manufacturer LIKE :query
                          OR c.category_name LIKE :query)
                   AND p.stock_quantity > 0
                   ORDER BY p.product_name ASC 
                   LIMIT 10";
    
    $stmt = $db->prepare($searchQuery);
    $searchTerm = '%' . $query . '%';
    $stmt->bindParam(':query', $searchTerm);
    $stmt->execute();
    
    $suggestions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'suggestions' => $suggestions
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching suggestions: ' . $e->getMessage()
    ]);
}
?>
