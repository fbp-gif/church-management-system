<?php
// includes/auth.php
// Check if session is already active before starting
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// User role constants
define('ROLE_ADMIN', 'admin');
define('ROLE_DISTRICT_MANAGER', 'district_manager');
define('ROLE_CENTER_MANAGER', 'center_manager');
define('ROLE_CHURCH_ADMIN', 'church_admin');

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Check if user is admin
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === ROLE_ADMIN;
}

// Check if user is district manager
function isDistrictManager() {
    return isset($_SESSION['role']) && $_SESSION['role'] === ROLE_DISTRICT_MANAGER;
}

// Check if user is center manager
function isCenterManager() {
    return isset($_SESSION['role']) && $_SESSION['role'] === ROLE_CENTER_MANAGER;
}

// Check if user is church admin
function isChurchAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === ROLE_CHURCH_ADMIN;
}

// Get current user ID
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? 0;
}

// Get current user role
function getCurrentUserRole() {
    return $_SESSION['role'] ?? '';
}

// Get current user name
function getCurrentUserName() {
    return $_SESSION['full_name'] ?? 'User';
}

// Require authentication
function requireAuth() {
    if(!isLoggedIn()) {
        header("Location: /District-management-system/auth/login.php");
        exit();
    }
}

// Require specific role
function requireRole($role) {
    requireAuth();
    if(!isset($_SESSION['role']) || $_SESSION['role'] !== $role) {
        header("Location: /District-management-system/modules/dashboard.php?error=unauthorized");
        exit();
    }
}

// Require admin role
function requireAdmin() {
    requireRole(ROLE_ADMIN);
}

// Log user activity
function logActivity($db, $action, $entity_type, $entity_id = null, $details = null) {
    try {
        // Check if activity_logs table exists
        $query = "INSERT INTO activity_logs (user_id, action, entity_type, entity_id, details, ip_address, created_at) 
                  VALUES (:user_id, :action, :entity_type, :entity_id, :details, :ip_address, NOW())";
        $stmt = $db->prepare($query);
        $stmt->execute([
            ':user_id' => $_SESSION['user_id'] ?? 0,
            ':action' => $action,
            ':entity_type' => $entity_type,
            ':entity_id' => $entity_id,
            ':details' => $details,
            ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? null
        ]);
    } catch(Exception $e) {
        // Silently fail if table doesn't exist
        error_log("Activity log error: " . $e->getMessage());
    }
}

// Redirect with message
function redirectWithMessage($url, $message, $type = 'success') {
    $separator = strpos($url, '?') === false ? '?' : '&';
    header("Location: " . $url . $separator . "msg=" . urlencode($message) . "&type=" . $type);
    exit();
}

// Check permissions for branch access
function canAccessBranch($db, $branch_id) {
    if(isAdmin() || isDistrictManager()) {
        return true;
    }
    
    if(isCenterManager()) {
        // Check if user's center manages this branch
        try {
            $query = "SELECT b.id FROM branches b 
                      JOIN user_centers uc ON b.center_id = uc.center_id 
                      WHERE b.id = :branch_id AND uc.user_id = :user_id";
            $stmt = $db->prepare($query);
            $stmt->execute([
                ':branch_id' => $branch_id,
                ':user_id' => $_SESSION['user_id']
            ]);
            return $stmt->rowCount() > 0;
        } catch(Exception $e) {
            return false;
        }
    }
    
    if(isChurchAdmin()) {
        // Check if user manages this church
        try {
            $query = "SELECT id FROM branches WHERE id = :branch_id AND manager_id = :user_id";
            $stmt = $db->prepare($query);
            $stmt->execute([
                ':branch_id' => $branch_id,
                ':user_id' => $_SESSION['user_id']
            ]);
            return $stmt->rowCount() > 0;
        } catch(Exception $e) {
            return false;
        }
    }
    
    return false;
}
?>