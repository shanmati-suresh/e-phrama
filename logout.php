<?php
require_once 'config/config.php';

if (isLoggedIn()) {
    // Clear session data
    session_destroy();
    
    // Clear session from database
    if (isset($_SESSION['user_id'])) {
        try {
            $database = new Database();
            $db = $database->connect();
            
            $deleteSessionQuery = "DELETE FROM user_sessions WHERE session_id = :session_id";
            $deleteSessionStmt = $db->prepare($deleteSessionQuery);
            $session_id = session_id();
            $deleteSessionStmt->bindParam(':session_id', $session_id);
            $deleteSessionStmt->execute();
        } catch (Exception $e) {
            // Log error but continue with logout
        }
    }
}

// Redirect to home page
header('Location: index.php');
exit();
?>
