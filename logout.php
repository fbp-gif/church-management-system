<?php
// modules/logout.php
require_once '../config/database.php';
require_once '../includes/auth.php';

if(isLoggedIn()) {
    $database = new Database();
    $db = $database->getConnection();
    
    // Log activity
    logActivity($db, 'logout', 'user', $_SESSION['user_id'], 'User logged out');
    
    // Clear remember me cookie
    if(isset($_COOKIE['remember_token'])) {
        setcookie('remember_token', '', time() - 3600, '/');
        
        // Clear token from database
        $query = "UPDATE users SET remember_token = NULL, token_expires = NULL WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->execute([':id' => $_SESSION['user_id']]);
    }
}

// Destroy session
session_start();
session_unset();
session_destroy();

// Redirect to login with message - FIXED: removed leading slash
header("Location: login.php?loggedout=1");
exit();
?>