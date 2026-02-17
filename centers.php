<?php
// modules/centers/centers.php
// Unified Centers Management - Combines index, add, edit, view functionality

// Turn on error reporting at the very top
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start output buffering to catch any errors
ob_start();

try {
    // Check if this is being included directly or accessed directly
    if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
        // Accessed directly
        require_once dirname(__DIR__, 2) . '/includes/auth.php';
        require_once dirname(__DIR__, 2) . '/config/database.php';
        $base_path = dirname(__DIR__, 2);
    } else {
        // Included from another file
        require_once '../includes/auth.php';
        require_once '../config/database.php';
        $base_path = '..';
    }

    // Initialize database
    $database = new Database();
    $db = $database->getConnection();

    // Check if connection is successful
    if (!$db) {
        throw new Exception("Database connection failed");
    }

    // Check if tables exist and create them if they don't
    try {
        // Check if centers table exists
        $db->query("SELECT 1 FROM centers LIMIT 1");
    } catch(PDOException $e) {
        // Create centers table if it doesn't exist
        $create_centers = "CREATE TABLE IF NOT EXISTS centers (
            id INT(11) AUTO_INCREMENT PRIMARY KEY,
            center_name VARCHAR(255) NOT NULL,
            center_code VARCHAR(50) NOT NULL UNIQUE,
            description TEXT,
            address TEXT,
            contact_person VARCHAR(255),
            contact_phone VARCHAR(50),
            created_at DATETIME,
            updated_at DATETIME,
            status ENUM('active', 'inactive') DEFAULT 'active'
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        $db->exec($create_centers);
    }

    // Determine action
    $action = isset($_GET['action']) ? $_GET['action'] : 'list';
    $id = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : 0;
    $error = '';
    $message = '';

    // Handle delete action
    if($action == 'delete' && isset($_GET['id']) && isAdmin()) {
        $delete_id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
        if($delete_id) {
            try {
                // Get center name before deleting
                $name_query = $db->prepare("SELECT center_name FROM centers WHERE id = :id");
                $name_query->bindParam(':id', $delete_id);
                $name_query->execute();
                $center_name = $name_query->fetchColumn();
                
                // Check if center has churches (if branches table exists)
                $has_churches = false;
                try {
                    $check = $db->prepare("SELECT COUNT(*) as count FROM branches WHERE center_id = :id");
                    $check->bindParam(':id', $delete_id);
                    $check->execute();
                    $result = $check->fetch(PDO::FETCH_ASSOC);
                    $has_churches = ($result['count'] > 0);
                } catch(PDOException $e) {
                    // branches table doesn't exist, so no churches
                    $has_churches = false;
                }
                
                if ($has_churches) {
                    $error = "Cannot delete center with existing churches. Please remove or transfer churches first.";
                } else {
                    $query = "DELETE FROM centers WHERE id = :id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':id', $delete_id);
                    
                    if($stmt->execute()) {
                        $message = "Center deleted successfully!";
                        // Check if logActivity function exists
                        if (function_exists('logActivity')) {
                            logActivity($db, 'delete', 'center', $delete_id, $center_name);
                        }
                    }
                }
            } catch(PDOException $e) {
                $error = "Error deleting center: " . $e->getMessage();
            }
        }
        // Redirect to list view after delete
        header("Location: centers.php?action=list&msg=deleted");
        exit();
    }

    // Handle form submissions for add/edit
    $form_data = [];
    $center = [];

    if ($action == 'edit' && $id > 0) {
        // Get center details for editing
        $query = "SELECT * FROM centers WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $center = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if(!$center) {
            header("Location: centers.php?action=list");
            exit();
        }
    }

    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $center_id = isset($_POST['center_id']) ? filter_var($_POST['center_id'], FILTER_VALIDATE_INT) : 0;
        $center_name = trim($_POST['center_name'] ?? '');
        $center_code = trim($_POST['center_code'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $contact_person = trim($_POST['contact_person'] ?? '');
        $contact_phone = trim($_POST['contact_phone'] ?? '');
        $status = trim($_POST['status'] ?? 'active');
        $form_data = $_POST;
        
        // Validation
        if(empty($center_name)) {
            $error = "Center name is required!";
        } elseif(empty($center_code)) {
            $error = "Center code is required!";
        } else {
            if ($action == 'add') {
                // Check if center code already exists
                $check = $db->prepare("SELECT id FROM centers WHERE center_code = :code");
                $check->bindParam(':code', $center_code);
                $check->execute();
                
                if($check->rowCount() > 0) {
                    $error = "Center code already exists!";
                } else {
                    try {
                        $query = "INSERT INTO centers (center_name, center_code, description, address, contact_person, contact_phone, status, created_at) 
                                  VALUES (:center_name, :center_code, :description, :address, :contact_person, :contact_phone, :status, NOW())";
                        
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(':center_name', $center_name);
                        $stmt->bindParam(':center_code', $center_code);
                        $stmt->bindParam(':description', $description);
                        $stmt->bindParam(':address', $address);
                        $stmt->bindParam(':contact_person', $contact_person);
                        $stmt->bindParam(':contact_phone', $contact_phone);
                        $stmt->bindParam(':status', $status);
                        
                        if($stmt->execute()) {
                            $new_id = $db->lastInsertId();
                            // Check if logActivity function exists
                            if (function_exists('logActivity')) {
                                logActivity($db, 'create', 'center', $new_id, $center_name);
                            }
                            
                            header("Location: centers.php?action=list&msg=added");
                            exit();
                        }
                    } catch(PDOException $e) {
                        $error = "Error adding center: " . $e->getMessage();
                    }
                }
            } elseif ($action == 'edit' && $id > 0) {
                // Check if center code already exists (excluding current center)
                $check = $db->prepare("SELECT id FROM centers WHERE center_code = :code AND id != :id");
                $check->bindParam(':code', $center_code);
                $check->bindParam(':id', $id);
                $check->execute();
                
                if($check->rowCount() > 0) {
                    $error = "Center code already exists!";
                } else {
                    try {
                        $query = "UPDATE centers SET 
                                  center_name = :center_name,
                                  center_code = :center_code,
                                  description = :description,
                                  address = :address,
                                  contact_person = :contact_person,
                                  contact_phone = :contact_phone,
                                  status = :status,
                                  updated_at = NOW()
                                  WHERE id = :id";
                        
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(':center_name', $center_name);
                        $stmt->bindParam(':center_code', $center_code);
                        $stmt->bindParam(':description', $description);
                        $stmt->bindParam(':address', $address);
                        $stmt->bindParam(':contact_person', $contact_person);
                        $stmt->bindParam(':contact_phone', $contact_phone);
                        $stmt->bindParam(':status', $status);
                        $stmt->bindParam(':id', $id);
                        
                        if($stmt->execute()) {
                            // Check if logActivity function exists
                            if (function_exists('logActivity')) {
                                logActivity($db, 'update', 'center', $id, $center_name);
                            }
                            
                            header("Location: centers.php?action=list&msg=updated");
                            exit();
                        } else {
                            $error = "Error updating center!";
                        }
                    } catch(PDOException $e) {
                        $error = "Database error: " . $e->getMessage();
                    }
                }
            }
        }
    }

    // Get all centers with counts
    $centers = [];
    try {
        // First check if branches table exists
        $branches_exist = false;
        try {
            $db->query("SELECT 1 FROM branches LIMIT 1");
            $branches_exist = true;
        } catch(PDOException $e) {
            $branches_exist = false;
        }
        
        // Get centers
        $query = "SELECT * FROM centers ORDER BY center_name";
        $stmt = $db->query($query);
        $centers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Add church_count and member_count for each center
        foreach ($centers as &$center_item) {
            $center_item['church_count'] = 0;
            $center_item['member_count'] = 0;
            
            if ($branches_exist) {
                // Get church count for this center
                $church_query = "SELECT COUNT(*) as church_count FROM branches WHERE center_id = :center_id";
                $church_stmt = $db->prepare($church_query);
                $church_stmt->bindParam(':center_id', $center_item['id']);
                $church_stmt->execute();
                $church_result = $church_stmt->fetch(PDO::FETCH_ASSOC);
                $center_item['church_count'] = $church_result['church_count'] ?? 0;
                
                // Get member count for this center
                try {
                    $member_query = "SELECT COUNT(*) as member_count 
                                   FROM members m 
                                   JOIN branches b ON m.branch_id = b.id 
                                   WHERE b.center_id = :center_id";
                    $member_stmt = $db->prepare($member_query);
                    $member_stmt->bindParam(':center_id', $center_item['id']);
                    $member_stmt->execute();
                    $member_result = $member_stmt->fetch(PDO::FETCH_ASSOC);
                    $center_item['member_count'] = $member_result['member_count'] ?? 0;
                } catch(PDOException $e) {
                    // members table doesn't exist
                    $center_item['member_count'] = 0;
                }
            }
        }
    } catch(PDOException $e) {
        if (empty($error)) $error = "Error loading centers: " . $e->getMessage();
    }

    // Get filters for list view
    $status_filter = isset($_GET['status']) && !empty($_GET['status']) ? $_GET['status'] : '';
    $search_term = isset($_GET['search']) ? trim($_GET['search']) : '';

    // If viewing a single center, get detailed info
    $view_center = null;
    $churches = [];
    
    if ($action == 'view' && $id > 0) {
        $view_query = "SELECT * FROM centers WHERE id = :id";
        $view_stmt = $db->prepare($view_query);
        $view_stmt->bindParam(':id', $id);
        $view_stmt->execute();
        $view_center = $view_stmt->fetch(PDO::FETCH_ASSOC);
        
        if(!$view_center) {
            header("Location: centers.php?action=list");
            exit();
        }
        
        // Get churches under this center with member counts
        try {
            $churches_query = "SELECT b.*, 
                                     (SELECT COUNT(*) FROM members WHERE branch_id = b.id) as member_count,
                                     (SELECT COUNT(*) FROM members WHERE branch_id = b.id AND status = 'active') as active_members
                              FROM branches b 
                              WHERE b.center_id = :center_id 
                              ORDER BY b.branch_name";
            $churches_stmt = $db->prepare($churches_query);
            $churches_stmt->bindParam(':center_id', $id);
            $churches_stmt->execute();
            $churches = $churches_stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            $churches = [];
        }
    }

    // Calculate statistics
    $total_centers = count($centers);
    $total_churches = 0;
    $total_members = 0;
    
    foreach($centers as $c) {
        $total_churches += $c['church_count'] ?? 0;
        $total_members += $c['member_count'] ?? 0;
    }

    // Set the correct include paths based on how the file is accessed
    if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
        // Accessed directly
        include_once $base_path . '/includes/header.php';
        include_once $base_path . '/includes/sidebar.php';
        $home_url = 'modules/centers/';
    } else {
        // Included from another file
        include_once '../includes/header.php';
        include_once '../includes/sidebar.php';
        $home_url = '';
    }

} catch (Exception $e) {
    // Catch any fatal errors and display them
    echo "<div style='background: #f8d7da; color: #721c24; padding: 20px; margin: 20px; border-radius: 5px; border: 1px solid #f5c6cb;'>";
    echo "<h3>System Error</h3>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "<p>File: " . $e->getFile() . " Line: " . $e->getLine() . "</p>";
    echo "</div>";
    exit();
}
?>

<?php if($action == 'list'): ?>
<!-- LIST VIEW -->
<div class="page-header">
    <h1><i class="fas fa-building" style="color: var(--secondary-green);"></i> Centers Management</h1>
    <div style="display: flex; gap: 10px;">
        <?php if(isAdmin() || (function_exists('isDistrictManager') && isDistrictManager())): ?>
        <a href="centers.php?action=add" class="btn btn-primary" style="background-color: var(--secondary-green); border-color: var(--secondary-green);">
            <i class="fas fa-plus-circle"></i> Add New Center
        </a>
        <?php endif; ?>
    </div>
</div>

<?php if(isset($_GET['msg'])): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i>
        <?php 
            if($_GET['msg'] == 'added') echo "Center added successfully!";
            if($_GET['msg'] == 'updated') echo "Center updated successfully!";
            if($_GET['msg'] == 'deleted') echo "Center deleted successfully!";
        ?>
    </div>
<?php endif; ?>

<?php if(!empty($error)): ?>
    <div class="alert alert-error">
        <i class="fas fa-exclamation-circle"></i>
        <?php echo htmlspecialchars($error); ?>
    </div>
<?php endif; ?>

<!-- Statistics Summary -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon" style="background-color: var(--secondary-green);">
            <i class="fas fa-building"></i>
        </div>
        <div class="stat-details">
            <h3>Total Centers</h3>
            <p class="stat-number"><?php echo $total_centers; ?></p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon" style="background-color: var(--accent-yellow);">
            <i class="fas fa-church"></i>
        </div>
        <div class="stat-details">
            <h3>Total Churches</h3>
            <p class="stat-number"><?php echo $total_churches; ?></p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon" style="background-color: var(--secondary-green);">
            <i class="fas fa-users"></i>
        </div>
        <div class="stat-details">
            <h3>Total Members</h3>
            <p class="stat-number"><?php echo $total_members; ?></p>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-filter" style="color: var(--accent-yellow);"></i> Filter Centers</h3>
    </div>
    <div class="card-body">
        <form method="GET" action="centers.php" class="filter-form">
            <input type="hidden" name="action" value="list">
            <div style="display: flex; gap: 1rem; align-items: flex-end; flex-wrap: wrap;">
                <div style="flex: 1; min-width: 150px;">
                    <label for="status" style="display: block; margin-bottom: 0.5rem; font-weight: 600;">Status</label>
                    <select name="status" id="status" class="form-control">
                        <option value="">All Status</option>
                        <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $status_filter == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
                
                <div style="flex: 2; min-width: 200px;">
                    <label for="search" style="display: block; margin-bottom: 0.5rem; font-weight: 600;">Search</label>
                    <input type="text" id="search" name="search" class="form-control" 
                           placeholder="Search by center name, code, contact..."
                           value="<?php echo htmlspecialchars($search_term); ?>">
                </div>
                
                <div style="display: flex; gap: 0.5rem;">
                    <button type="submit" class="btn btn-primary" style="background-color: var(--secondary-green); border-color: var(--secondary-green);">
                        <i class="fas fa-search"></i> Filter
                    </button>
                    <a href="centers.php?action=list" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Clear
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-list" style="color: var(--accent-yellow);"></i> Centers List</h3>
        <span class="badge badge-success" style="background-color: var(--secondary-green);"><?php echo $total_centers; ?> Total</span>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table" id="centers-table">
                <thead>
                    <tr>
                        <th>Center Details</th>
                        <th>Contact Information</th>
                        <th>Churches</th>
                        <th>Members</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($centers as $center_item): ?>
                    <tr>
                        <td>
                            <div style="font-weight: 700; color: var(--neutral-800);">
                                <i class="fas fa-building" style="color: var(--accent-yellow); margin-right: 8px;"></i>
                                <?php echo htmlspecialchars($center_item['center_name']); ?>
                            </div>
                            <div style="font-size: 0.75rem; color: var(--neutral-500);">
                                <i class="fas fa-qrcode" style="color: var(--secondary-green);"></i>
                                <?php echo htmlspecialchars($center_item['center_code']); ?>
                            </div>
                        </td>
                        <td>
                            <?php if(!empty($center_item['contact_person'])): ?>
                                <div style="margin-bottom: 5px;">
                                    <i class="fas fa-user" style="color: var(--secondary-green); margin-right: 8px;"></i>
                                    <?php echo htmlspecialchars($center_item['contact_person']); ?>
                                </div>
                            <?php endif; ?>
                            <?php if(!empty($center_item['contact_phone'])): ?>
                                <div style="font-size: 0.875rem;">
                                    <i class="fas fa-phone" style="color: var(--accent-yellow);"></i>
                                    <?php echo htmlspecialchars($center_item['contact_phone']); ?>
                                </div>
                            <?php endif; ?>
                            <?php if(empty($center_item['contact_person']) && empty($center_item['contact_phone'])): ?>
                                <span style="color: var(--neutral-400);">No contact info</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge badge-warning" style="background-color: var(--accent-yellow); color: var(--neutral-900); padding: 5px 12px;">
                                <i class="fas fa-church"></i> <?php echo $center_item['church_count'] ?? 0; ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-success" style="background-color: var(--secondary-green);">
                                <i class="fas fa-users"></i> <?php echo $center_item['member_count'] ?? 0; ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge <?php echo ($center_item['status'] ?? 'active') == 'active' ? 'badge-success' : 'badge-secondary'; ?>" 
                                  style="<?php echo ($center_item['status'] ?? 'active') == 'active' ? 'background-color: var(--secondary-green);' : 'background-color: var(--neutral-400);'; ?>">
                                <?php echo ucfirst($center_item['status'] ?? 'active'); ?>
                            </span>
                        </td>
                        <td>
                            <div style="display: flex; gap: 0.5rem;">
                                <a href="centers.php?action=view&id=<?php echo $center_item['id']; ?>" class="btn btn-sm btn-info" title="View" style="background-color: var(--secondary-green); border-color: var(--secondary-green);">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="centers.php?action=edit&id=<?php echo $center_item['id']; ?>" class="btn btn-sm btn-warning" title="Edit" style="background-color: var(--accent-yellow); border-color: var(--accent-yellow); color: var(--neutral-900);">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <?php if(isAdmin()): ?>
                                <a href="centers.php?action=delete&id=<?php echo $center_item['id']; ?>&status=<?php echo urlencode($status_filter); ?>&search=<?php echo urlencode($search_term); ?>" 
                                   class="btn btn-sm btn-danger" 
                                   title="Delete"
                                   onclick="return confirm('⚠️ Are you sure you want to delete this center?\nThis action cannot be undone if no churches are attached.')">
                                    <i class="fas fa-trash"></i>
                                </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if(empty($centers)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 3rem;">
                            <i class="fas fa-building" style="font-size: 3rem; color: var(--neutral-300); margin-bottom: 1rem;"></i>
                            <h3 style="color: var(--neutral-500);">No Centers Found</h3>
                            <p style="color: var(--neutral-400); margin-bottom: 1rem;">
                                <?php echo $search_term ? 'No results match your search criteria.' : 'Get started by adding your first center.'; ?>
                            </p>
                            <?php if(isAdmin() || (function_exists('isDistrictManager') && isDistrictManager())): ?>
                            <a href="centers.php?action=add" class="btn btn-primary" style="background-color: var(--secondary-green); border-color: var(--secondary-green);">
                                <i class="fas fa-plus-circle"></i> Add New Center
                            </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php elseif($action == 'add' || $action == 'edit'): ?>
<!-- ADD/EDIT FORM VIEW -->
<div class="page-header">
    <h1><i class="fas fa-<?php echo $action == 'add' ? 'plus-circle' : 'edit'; ?>" style="color: var(--secondary-green);"></i> <?php echo $action == 'add' ? 'Add New Center' : 'Edit Center'; ?></h1>
    <div>
        <?php if($action == 'edit' && $id > 0): ?>
        <a href="centers.php?action=view&id=<?php echo $id; ?>" class="btn btn-info" style="background-color: var(--secondary-green); border-color: var(--secondary-green);">
            <i class="fas fa-eye"></i> View Center
        </a>
        <?php endif; ?>
        <a href="centers.php?action=list" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Centers
        </a>
    </div>
</div>

<?php if(!empty($error)): ?>
    <div class="alert alert-error">
        <i class="fas fa-exclamation-circle"></i>
        <?php echo htmlspecialchars($error); ?>
    </div>
<?php endif; ?>

<form method="POST" action="centers.php?action=<?php echo $action; ?><?php echo $id ? '&id=' . $id : ''; ?>">
    <?php if($action == 'edit'): ?>
        <input type="hidden" name="center_id" value="<?php echo $center['id']; ?>">
    <?php endif; ?>
    
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-building" style="color: var(--secondary-green);"></i> Center Information</h3>
            <?php if($action == 'edit'): ?>
            <span class="badge badge-info" style="background-color: var(--accent-yellow); color: var(--neutral-900);">Code: <?php echo htmlspecialchars($center['center_code']); ?></span>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <div class="form-row">
                <div class="form-group" style="flex: 1;">
                    <label for="center_name">
                        <i class="fas fa-building" style="color: var(--accent-yellow);"></i> Center Name *
                    </label>
                    <input type="text" id="center_name" name="center_name" class="form-control" 
                           placeholder="e.g., Johannesburg District"
                           value="<?php 
                           if($action == 'edit') {
                               echo htmlspecialchars($center['center_name'] ?? '');
                           } else {
                               echo htmlspecialchars($form_data['center_name'] ?? '');
                           }
                           ?>" 
                           required>
                </div>
                
                <div class="form-group" style="flex: 1;">
                    <label for="center_code">
                        <i class="fas fa-qrcode" style="color: var(--secondary-green);"></i> Center Code *
                    </label>
                    <input type="text" id="center_code" name="center_code" class="form-control" 
                           placeholder="e.g., JHB001"
                           value="<?php 
                           if($action == 'edit') {
                               echo htmlspecialchars($center['center_code'] ?? '');
                           } else {
                               echo htmlspecialchars($form_data['center_code'] ?? '');
                           }
                           ?>" 
                           required>
                    <small style="color: var(--neutral-500);">Unique identifier for the center</small>
                </div>
            </div>
            
            <div class="form-group">
                <label for="description">
                    <i class="fas fa-align-left" style="color: var(--accent-yellow);"></i> Description
                </label>
                <textarea id="description" name="description" class="form-control" rows="3" 
                          placeholder="Enter center description, mission, or vision"><?php 
                          if($action == 'edit') {
                              echo htmlspecialchars($center['description'] ?? '');
                          } else {
                              echo htmlspecialchars($form_data['description'] ?? '');
                          }
                          ?></textarea>
            </div>
            
            <div class="form-group">
                <label for="address">
                    <i class="fas fa-map-marker-alt" style="color: var(--accent-yellow);"></i> Address
                </label>
                <textarea id="address" name="address" class="form-control" rows="2" 
                          placeholder="Enter physical address"><?php 
                          if($action == 'edit') {
                              echo htmlspecialchars($center['address'] ?? '');
                          } else {
                              echo htmlspecialchars($form_data['address'] ?? '');
                          }
                          ?></textarea>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-address-book" style="color: var(--accent-yellow);"></i> Contact Information</h3>
        </div>
        <div class="card-body">
            <div class="form-row">
                <div class="form-group" style="flex: 1;">
                    <label for="contact_person">
                        <i class="fas fa-user" style="color: var(--secondary-green);"></i> Contact Person
                    </label>
                    <input type="text" id="contact_person" name="contact_person" class="form-control" 
                           placeholder="Full name of contact person"
                           value="<?php 
                           if($action == 'edit') {
                               echo htmlspecialchars($center['contact_person'] ?? '');
                           } else {
                               echo htmlspecialchars($form_data['contact_person'] ?? '');
                           }
                           ?>">
                </div>
                
                <div class="form-group" style="flex: 1;">
                    <label for="contact_phone">
                        <i class="fas fa-phone" style="color: var(--accent-yellow);"></i> Contact Phone
                    </label>
                    <input type="tel" id="contact_phone" name="contact_phone" class="form-control" 
                           placeholder="e.g., +27 11 123 4567"
                           value="<?php 
                           if($action == 'edit') {
                               echo htmlspecialchars($center['contact_phone'] ?? '');
                           } else {
                               echo htmlspecialchars($form_data['contact_phone'] ?? '');
                           }
                           ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label for="status">
                    <i class="fas fa-toggle-on" style="color: var(--accent-yellow);"></i> Status
                </label>
                <select id="status" name="status" class="form-control">
                    <option value="active" <?php 
                       if($action == 'edit') {
                           echo ($center['status'] ?? '') == 'active' ? 'selected' : '';
                       } else {
                           echo (isset($form_data['status']) && $form_data['status'] == 'active') ? 'selected' : '';
                       }
                    ?>>Active</option>
                    <option value="inactive" <?php 
                       if($action == 'edit') {
                           echo ($center['status'] ?? '') == 'inactive' ? 'selected' : '';
                       } else {
                           echo (isset($form_data['status']) && $form_data['status'] == 'inactive') ? 'selected' : '';
                       }
                    ?>>Inactive</option>
                </select>
            </div>
        </div>
    </div>
    
    <div style="display: flex; gap: 1rem; margin-top: 1rem;">
        <button type="submit" class="btn btn-primary" style="padding: 1rem 2rem; background-color: var(--secondary-green); border-color: var(--secondary-green);">
            <i class="fas fa-save"></i> <?php echo $action == 'add' ? 'Save Center' : 'Update Center'; ?>
        </button>
        <a href="centers.php?action=list" class="btn btn-secondary" style="padding: 1rem 2rem;">
            <i class="fas fa-times"></i> Cancel
        </a>
    </div>
</form>

<?php elseif($action == 'view' && $id > 0 && $view_center): ?>
<!-- VIEW SINGLE CENTER -->
<?php 
$total_churches = count($churches);
$total_members = 0;
$total_active = 0;

if (!empty($churches)) {
    $total_members = array_sum(array_column($churches, 'member_count'));
    $total_active = array_sum(array_column($churches, 'active_members'));
}
?>

<div class="page-header">
    <h1>
        <i class="fas fa-building" style="color: var(--secondary-green);"></i>
        Center Profile
    </h1>
    <div style="display: flex; gap: 0.5rem;">
        <a href="centers.php?action=edit&id=<?php echo $view_center['id']; ?>" class="btn btn-warning" style="background-color: var(--accent-yellow); border-color: var(--accent-yellow); color: var(--neutral-900);">
            <i class="fas fa-edit"></i> Edit Center
        </a>
        <a href="centers.php?action=list" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Centers
        </a>
    </div>
</div>

<!-- Center Profile Header -->
<div style="background: linear-gradient(135deg, var(--secondary-green), #0f766e); border-radius: var(--radius-xl); padding: 2.5rem; margin-bottom: 2rem; color: white;">
    <div style="display: flex; gap: 2rem; align-items: center; flex-wrap: wrap;">
        <!-- Icon -->
        <div style="width: 120px; height: 120px; background: linear-gradient(135deg, var(--accent-yellow), #e6b800); border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 4px solid rgba(255,255,255,0.2);">
            <i class="fas fa-building" style="font-size: 3rem; color: var(--neutral-900);"></i>
        </div>
        
        <!-- Center Info -->
        <div style="flex: 1;">
            <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 0.5rem; flex-wrap: wrap;">
                <h1 style="font-size: 2.5rem; margin: 0;"><?php echo htmlspecialchars($view_center['center_name']); ?></h1>
                <span class="badge" style="background: var(--accent-yellow); color: var(--neutral-900); font-weight: 600;">
                    <?php echo ucfirst($view_center['status'] ?? 'active'); ?>
                </span>
            </div>
            
            <div style="display: flex; gap: 2rem; margin-bottom: 1rem; flex-wrap: wrap;">
                <div>
                    <div style="color: rgba(255,255,255,0.8); font-size: 0.875rem;">Center Code</div>
                    <div style="font-size: 1.25rem; font-weight: 600;"><?php echo htmlspecialchars($view_center['center_code']); ?></div>
                </div>
                <div>
                    <div style="color: rgba(255,255,255,0.8); font-size: 0.875rem;">Total Churches</div>
                    <div style="font-size: 1.25rem; font-weight: 600;"><?php echo $total_churches; ?></div>
                </div>
                <div>
                    <div style="color: rgba(255,255,255,0.8); font-size: 0.875rem;">Total Members</div>
                    <div style="font-size: 1.25rem; font-weight: 600;"><?php echo $total_members; ?></div>
                </div>
            </div>
            
            <?php if(!empty($view_center['description'])): ?>
            <div style="color: rgba(255,255,255,0.9);">
                <i class="fas fa-quote-left"></i> <?php echo htmlspecialchars($view_center['description']); ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem;">
    <!-- Left Column - Churches List -->
    <div>
        <!-- Churches Card -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-church" style="color: var(--secondary-green);"></i> Churches in this Center</h3>
                <span class="badge badge-success" style="background-color: var(--secondary-green);"><?php echo $total_churches; ?> Churches</span>
            </div>
            <div class="card-body">
                <?php if(count($churches) > 0): ?>
                <div class="table-responsive">
                    <table class="table" style="width: 100%;">
                        <thead>
                            <tr>
                                <th>Church Name</th>
                                <th>Code</th>
                                <th>Pastor</th>
                                <th>Members</th>
                                <th>Active</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($churches as $church): ?>
                            <tr>
                                <td>
                                    <div style="font-weight: 600;">
                                        <i class="fas fa-church" style="color: var(--accent-yellow); margin-right: 8px;"></i>
                                        <?php echo htmlspecialchars($church['branch_name']); ?>
                                    </div>
                                </td>
                                <td>
                                    <span style="font-family: monospace; font-weight: 600;"><?php echo htmlspecialchars($church['branch_code']); ?></span>
                                </td>
                                <td>
                                    <?php if(!empty($church['pastor_name'])): ?>
                                        <i class="fas fa-user-tie" style="color: var(--secondary-green);"></i>
                                        <?php echo htmlspecialchars($church['pastor_name']); ?>
                                    <?php else: ?>
                                        <span style="color: var(--neutral-400);">Not assigned</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-warning" style="background-color: var(--accent-yellow); color: var(--neutral-900);">
                                        <?php echo number_format($church['member_count']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-success" style="background-color: var(--secondary-green);">
                                        <?php echo number_format($church['active_members']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 0.5rem;">
                                        <a href="<?php echo $base_path; ?>/branches/view.php?id=<?php echo $church['id']; ?>" class="btn btn-sm btn-info" title="View" style="background-color: var(--secondary-green); border-color: var(--secondary-green);">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="<?php echo $base_path; ?>/branches/edit.php?id=<?php echo $church['id']; ?>" class="btn btn-sm btn-warning" title="Edit" style="background-color: var(--accent-yellow); border-color: var(--accent-yellow); color: var(--neutral-900);">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="<?php echo $base_path; ?>/modules/members/members.php?branch_id=<?php echo $church['id']; ?>" class="btn btn-sm btn-info" title="Members" style="background-color: var(--secondary-green); border-color: var(--secondary-green);">
                                            <i class="fas fa-users"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div style="text-align: center; padding: 3rem;">
                    <i class="fas fa-church" style="font-size: 3rem; color: var(--neutral-300); margin-bottom: 1rem;"></i>
                    <h3 style="color: var(--neutral-500);">No Churches Found</h3>
                    <p style="color: var(--neutral-400); margin-bottom: 1rem;">This center doesn't have any churches yet.</p>
                    <a href="<?php echo $base_path; ?>/branches/add.php?center_id=<?php echo $view_center['id']; ?>" class="btn btn-primary" style="background-color: var(--secondary-green); border-color: var(--secondary-green);">
                        <i class="fas fa-plus-circle"></i> Add First Church
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Right Column - Contact Info & Stats -->
    <div>
        <!-- Contact Information Card -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-address-card" style="color: var(--accent-yellow);"></i> Contact Information</h3>
            </div>
            <div class="card-body">
                <div style="display: flex; flex-direction: column; gap: 1rem;">
                    <?php if(!empty($view_center['contact_person'])): ?>
                    <div style="display: flex; align-items: center; gap: 1rem;">
                        <div style="width: 45px; height: 45px; background: rgba(76, 175, 80, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-user" style="color: var(--secondary-green);"></i>
                        </div>
                        <div>
                            <div style="color: var(--neutral-500); font-size: 0.875rem;">Contact Person</div>
                            <div style="font-weight: 600;"><?php echo htmlspecialchars($view_center['contact_person']); ?></div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if(!empty($view_center['contact_phone'])): ?>
                    <div style="display: flex; align-items: center; gap: 1rem;">
                        <div style="width: 45px; height: 45px; background: rgba(255, 193, 7, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-phone" style="color: var(--accent-yellow);"></i>
                        </div>
                        <div>
                            <div style="color: var(--neutral-500); font-size: 0.875rem;">Phone</div>
                            <div style="font-weight: 600;">
                                <a href="tel:<?php echo htmlspecialchars($view_center['contact_phone']); ?>" style="color: var(--neutral-800); text-decoration: none;">
                                    <?php echo htmlspecialchars($view_center['contact_phone']); ?>
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if(!empty($view_center['address'])): ?>
                    <div style="display: flex; align-items: flex-start; gap: 1rem;">
                        <div style="width: 45px; height: 45px; background: rgba(76, 175, 80, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-map-marker-alt" style="color: var(--secondary-green);"></i>
                        </div>
                        <div>
                            <div style="color: var(--neutral-500); font-size: 0.875rem;">Address</div>
                            <div style="font-weight: 600;"><?php echo nl2br(htmlspecialchars($view_center['address'])); ?></div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if(empty($view_center['contact_person']) && empty($view_center['contact_phone']) && empty($view_center['address'])): ?>
                    <div style="text-align: center; padding: 2rem; color: var(--neutral-500);">
                        <i class="fas fa-info-circle"></i> No contact information available
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Statistics Card -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-chart-pie" style="color: var(--accent-yellow);"></i> Statistics</h3>
            </div>
            <div class="card-body">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div style="background: rgba(255, 193, 7, 0.1); padding: 1.5rem; border-radius: var(--radius-lg); text-align: center;">
                        <div style="font-size: 2rem; font-weight: 700; color: var(--accent-yellow);">
                            <?php echo $total_churches; ?>
                        </div>
                        <div style="color: var(--neutral-600); font-weight: 500;">Churches</div>
                    </div>
                    
                    <div style="background: rgba(76, 175, 80, 0.1); padding: 1.5rem; border-radius: var(--radius-lg); text-align: center;">
                        <div style="font-size: 2rem; font-weight: 700; color: var(--secondary-green);">
                            <?php echo number_format($total_members); ?>
                        </div>
                        <div style="color: var(--neutral-600); font-weight: 500;">Members</div>
                    </div>
                    
                    <div style="background: rgba(255, 193, 7, 0.1); padding: 1.5rem; border-radius: var(--radius-lg); text-align: center;">
                        <div style="font-size: 2rem; font-weight: 700; color: var(--accent-yellow);">
                            <?php echo $total_active; ?>
                        </div>
                        <div style="color: var(--neutral-600); font-weight: 500;">Active Members</div>
                    </div>
                    
                    <div style="background: rgba(76, 175, 80, 0.1); padding: 1.5rem; border-radius: var(--radius-lg); text-align: center;">
                        <div style="font-size: 2rem; font-weight: 700; color: var(--secondary-green);">
                            <?php echo $total_churches > 0 ? round($total_members / $total_churches, 1) : 0; ?>
                        </div>
                        <div style="color: var(--neutral-600); font-weight: 500;">Avg/Church</div>
                    </div>
                </div>
                
                <div style="margin-top: 1.5rem; padding-top: 1.5rem; border-top: 2px solid var(--neutral-200);">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                        <span style="color: var(--neutral-600); font-weight: 500;">Created:</span>
                        <span style="font-weight: 600; color: var(--neutral-800);">
                            <?php echo date('F d, Y', strtotime($view_center['created_at'])); ?>
                        </span>
                    </div>
                    <?php if(!empty($view_center['updated_at'])): ?>
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span style="color: var(--neutral-600); font-weight: 500;">Updated:</span>
                        <span style="font-weight: 600; color: var(--neutral-800);">
                            <?php echo date('F d, Y', strtotime($view_center['updated_at'])); ?>
                        </span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions Card -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-bolt" style="color: var(--accent-yellow);"></i> Quick Actions</h3>
            </div>
            <div class="card-body">
                <div style="display: grid; gap: 0.75rem;">
                    <a href="<?php echo $base_path; ?>/branches/add.php?center_id=<?php echo $view_center['id']; ?>" class="btn btn-warning" style="display: flex; align-items: center; justify-content: center; gap: 0.5rem; background-color: var(--accent-yellow); border-color: var(--accent-yellow); color: var(--neutral-900);">
                        <i class="fas fa-plus-circle"></i> Add Church
                    </a>
                    <a href="centers.php?action=edit&id=<?php echo $view_center['id']; ?>" class="btn btn-info" style="display: flex; align-items: center; justify-content: center; gap: 0.5rem; background-color: var(--secondary-green); border-color: var(--secondary-green);">
                        <i class="fas fa-edit"></i> Edit Center
                    </a>
                    <?php if(isAdmin()): ?>
                    <a href="centers.php?action=delete&id=<?php echo $view_center['id']; ?>" 
                       class="btn btn-danger" 
                       style="display: flex; align-items: center; justify-content: center; gap: 0.5rem;"
                       onclick="return confirm('⚠️ Are you sure you want to delete this center?\nThis action cannot be undone if no churches are attached.')">
                        <i class="fas fa-trash"></i> Delete Center
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php else: ?>
<!-- Default redirect to list -->
<?php header("Location: centers.php?action=list"); exit(); ?>
<?php endif; ?>

<?php
// Set the correct footer path
if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
    include_once $base_path . '/includes/footer.php';
} else {
    include_once '../includes/footer.php';
}

// Flush the output buffer
ob_end_flush();
?>