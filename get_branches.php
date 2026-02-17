<?php
// api/get_branches.php - Combined API endpoint to get churches/branches for a center
header('Content-Type: application/json');

session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

require_once dirname(__DIR__) . '/config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    $center_id = isset($_GET['center_id']) ? filter_var($_GET['center_id'], FILTER_VALIDATE_INT) : 0;
    
    if ($center_id > 0) {
        $query = "SELECT id, branch_name, branch_code FROM branches WHERE center_id = :center_id AND status = 'active' ORDER BY branch_name";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':center_id', $center_id);
        $stmt->execute();
        $branches = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode($branches);
    } else {
        echo json_encode([]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>