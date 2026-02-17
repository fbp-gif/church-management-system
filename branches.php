<?php
// modules/branches/branches.php - Combined branch management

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
                // Check if branch has members
                $check = $db->prepare("SELECT COUNT(*) as count FROM members WHERE branch_id = :id");
                $check->bindParam(':id', $delete_id);
                $check->execute();
                $result = $check->fetch(PDO::FETCH_ASSOC);
                
                if($result['count'] > 0) {
                    $error = "Cannot delete church with existing members. Please transfer or delete members first.";
                    $_SESSION['error'] = $error;
                } else {
                    $query = "DELETE FROM branches WHERE id = :id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':id', $delete_id);
                    
                    if($stmt->execute()) {
                        $message = "Church deleted successfully!";
                    }
                }
            } catch(PDOException $e) {
                $error = "Error deleting church: " . $e->getMessage();
            }
        }
        // Redirect to list view after delete
        header("Location: branches.php?action=list&msg=deleted");
        exit();
    }

    // Handle form submissions for add/edit
    $form_data = [];
    $branch = [];

    if ($action == 'edit' && $id > 0) {
        // Get branch details for editing
        $query = "SELECT * FROM branches WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $branch = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if(!$branch) {
            header("Location: branches.php?action=list");
            exit();
        }
    }

    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        if ($action == 'add' || $action == 'edit') {
            $center_id = trim($_POST['center_id'] ?? '');
            $branch_name = trim($_POST['branch_name'] ?? '');
            $branch_code = trim($_POST['branch_code'] ?? '');
            $district = trim($_POST['district'] ?? '');
            $circuit = trim($_POST['circuit'] ?? '');
            $address = trim($_POST['address'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $founded_date = !empty($_POST['founded_date']) ? $_POST['founded_date'] : null;
            $pastor_name = trim($_POST['pastor_name'] ?? '');
            $status = trim($_POST['status'] ?? 'active');
            $form_data = $_POST;
            
            // Validation
            if(empty($center_id)) {
                $error = "Please select a center!";
            } elseif(empty($branch_name)) {
                $error = "Church name is required!";
            } elseif(empty($branch_code)) {
                $error = "Church code is required!";
            } else {
                if ($action == 'add') {
                    // Check if branch code already exists
                    $check = $db->prepare("SELECT id FROM branches WHERE branch_code = :code");
                    $check->bindParam(':code', $branch_code);
                    $check->execute();
                    
                    if($check->rowCount() > 0) {
                        $error = "Church code already exists!";
                    } else {
                        try {
                            $query = "INSERT INTO branches (center_id, branch_name, branch_code, district, circuit, address, phone, email, founded_date, pastor_name, status, created_at) 
                                      VALUES (:center_id, :branch_name, :branch_code, :district, :circuit, :address, :phone, :email, :founded_date, :pastor_name, :status, NOW())";
                            
                            $stmt = $db->prepare($query);
                            $stmt->bindParam(':center_id', $center_id);
                            $stmt->bindParam(':branch_name', $branch_name);
                            $stmt->bindParam(':branch_code', $branch_code);
                            $stmt->bindParam(':district', $district);
                            $stmt->bindParam(':circuit', $circuit);
                            $stmt->bindParam(':address', $address);
                            $stmt->bindParam(':phone', $phone);
                            $stmt->bindParam(':email', $email);
                            $stmt->bindParam(':founded_date', $founded_date);
                            $stmt->bindParam(':pastor_name', $pastor_name);
                            $stmt->bindParam(':status', $status);
                            
                            if($stmt->execute()) {
                                header("Location: branches.php?action=list&msg=added");
                                exit();
                            }
                        } catch(PDOException $e) {
                            $error = "Error adding church: " . $e->getMessage();
                        }
                    }
                } elseif ($action == 'edit' && $id > 0) {
                    // Check if branch code already exists (excluding current branch)
                    $check = $db->prepare("SELECT id FROM branches WHERE branch_code = :code AND id != :id");
                    $check->bindParam(':code', $branch_code);
                    $check->bindParam(':id', $id);
                    $check->execute();
                    
                    if($check->rowCount() > 0) {
                        $error = "Church code already exists!";
                    } else {
                        try {
                            $query = "UPDATE branches SET 
                                      center_id = :center_id,
                                      branch_name = :branch_name,
                                      branch_code = :branch_code,
                                      district = :district,
                                      circuit = :circuit,
                                      address = :address,
                                      phone = :phone,
                                      email = :email,
                                      founded_date = :founded_date,
                                      pastor_name = :pastor_name,
                                      status = :status,
                                      updated_at = NOW()
                                      WHERE id = :id";
                            
                            $stmt = $db->prepare($query);
                            $stmt->bindParam(':center_id', $center_id);
                            $stmt->bindParam(':branch_name', $branch_name);
                            $stmt->bindParam(':branch_code', $branch_code);
                            $stmt->bindParam(':district', $district);
                            $stmt->bindParam(':circuit', $circuit);
                            $stmt->bindParam(':address', $address);
                            $stmt->bindParam(':phone', $phone);
                            $stmt->bindParam(':email', $email);
                            $stmt->bindParam(':founded_date', $founded_date);
                            $stmt->bindParam(':pastor_name', $pastor_name);
                            $stmt->bindParam(':status', $status);
                            $stmt->bindParam(':id', $id);
                            
                            if($stmt->execute()) {
                                header("Location: branches.php?action=list&msg=updated");
                                exit();
                            } else {
                                $error = "Error updating church!";
                            }
                        } catch(PDOException $e) {
                            $error = "Database error: " . $e->getMessage();
                        }
                    }
                }
            }
        }
    }

    // Get all centers for dropdown
    try {
        $centers = $db->query("SELECT id, center_name FROM centers ORDER BY center_name")->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        $centers = [];
        if (empty($error)) $error = "Error loading centers: " . $e->getMessage();
    }

    // Get filters for list view
    $center_filter = isset($_GET['center_id']) && !empty($_GET['center_id']) ? filter_var($_GET['center_id'], FILTER_VALIDATE_INT) : '';
    $status_filter = isset($_GET['status']) && !empty($_GET['status']) ? $_GET['status'] : '';
    $search_term = isset($_GET['search']) ? trim($_GET['search']) : '';

    // Get all centers for filters
    try {
        $all_centers = $db->query("SELECT id, center_name FROM centers ORDER BY center_name")->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        $all_centers = [];
    }

    // Build query for branches list
    $query = "SELECT b.*, c.center_name, 
                     (SELECT COUNT(*) FROM members WHERE branch_id = b.id) as member_count 
              FROM branches b 
              JOIN centers c ON b.center_id = c.id 
              WHERE 1=1";

    $params = [];

    if(!empty($center_filter)) {
        $query .= " AND b.center_id = :center_id";
        $params[':center_id'] = $center_filter;
    }

    if(!empty($status_filter)) {
        $query .= " AND b.status = :status";
        $params[':status'] = $status_filter;
    }

    if(!empty($search_term)) {
        $query .= " AND (b.branch_name LIKE :search1 
                         OR b.branch_code LIKE :search2 
                         OR b.district LIKE :search3 
                         OR b.pastor_name LIKE :search4)";
        $search_param = '%' . $search_term . '%';
        $params[':search1'] = $search_param;
        $params[':search2'] = $search_param;
        $params[':search3'] = $search_param;
        $params[':search4'] = $search_param;
    }

    $query .= " ORDER BY c.center_name, b.branch_name";

    try {
        $stmt = $db->prepare($query);
        foreach($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        $branches = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        $branches = [];
        if (empty($error)) $error = "Error loading churches: " . $e->getMessage();
    }

    // If viewing a single branch, get detailed info
    $view_branch = null;
    $stats = null;
    $recent_members = null;
    $church_age = '';
    
    if ($action == 'view' && $id > 0) {
        $view_query = "SELECT b.*, c.center_name, c.center_code 
                      FROM branches b 
                      JOIN centers c ON b.center_id = c.id 
                      WHERE b.id = :id";
        $view_stmt = $db->prepare($view_query);
        $view_stmt->bindParam(':id', $id);
        $view_stmt->execute();
        $view_branch = $view_stmt->fetch(PDO::FETCH_ASSOC);
        
        if(!$view_branch) {
            header("Location: branches.php?action=list");
            exit();
        }
        
        // Get member statistics
        $stats_query = "SELECT 
                        COUNT(*) as total_members,
                        SUM(CASE WHEN gender = 'Male' THEN 1 ELSE 0 END) as male_count,
                        SUM(CASE WHEN gender = 'Female' THEN 1 ELSE 0 END) as female_count,
                        SUM(CASE WHEN baptism_status = 'baptized' THEN 1 ELSE 0 END) as baptized_count,
                        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_count,
                        SUM(CASE WHEN DATE(join_date) >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as new_members_30d
                        FROM members WHERE branch_id = :branch_id";
        $stats_stmt = $db->prepare($stats_query);
        $stats_stmt->bindParam(':branch_id', $id);
        $stats_stmt->execute();
        $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

        // Get recent members
        $members_query = "SELECT * FROM members 
                          WHERE branch_id = :branch_id 
                          ORDER BY created_at DESC 
                          LIMIT 10";
        $members_stmt = $db->prepare($members_query);
        $members_stmt->bindParam(':branch_id', $id);
        $members_stmt->execute();
        $recent_members = $members_stmt->fetchAll(PDO::FETCH_ASSOC);

        // Calculate age of church
        if($view_branch['founded_date']) {
            try {
                $founded = new DateTime($view_branch['founded_date']);
                $today = new DateTime();
                $interval = $founded->diff($today);
                $church_age = $interval->y . ' years, ' . $interval->m . ' months';
            } catch(Exception $e) {
                $church_age = '';
            }
        }
    }

    // Set the correct include paths based on how the file is accessed
    if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
        // Accessed directly
        include_once $base_path . '/includes/header.php';
        include_once $base_path . '/includes/sidebar.php';
        $home_url = 'modules/branches/';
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
    <h1><i class="fas fa-church" style="color: var(--secondary-green);"></i> Churches Management</h1>
    <?php if(isAdmin() || isDistrictManager()): ?>
    <a href="branches.php?action=add" class="btn btn-primary" style="background-color: var(--secondary-green); border-color: var(--secondary-green);">
        <i class="fas fa-plus-circle"></i> Add New Church
    </a>
    <?php endif; ?>
</div>

<?php if(isset($_GET['msg'])): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i>
        <?php 
            if($_GET['msg'] == 'added') echo "Church added successfully!";
            if($_GET['msg'] == 'updated') echo "Church updated successfully!";
            if($_GET['msg'] == 'deleted') echo "Church deleted successfully!";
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
            <i class="fas fa-church"></i>
        </div>
        <div class="stat-details">
            <h3>Total Churches</h3>
            <p class="stat-number"><?php echo count($branches); ?></p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon" style="background-color: var(--accent-yellow);">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="stat-details">
            <h3>Active Churches</h3>
            <p class="stat-number">
                <?php 
                $active_count = 0;
                foreach($branches as $b) {
                    if($b['status'] == 'active') $active_count++;
                }
                echo $active_count;
                ?>
            </p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon" style="background-color: var(--secondary-green);">
            <i class="fas fa-users"></i>
        </div>
        <div class="stat-details">
            <h3>Total Members</h3>
            <p class="stat-number">
                <?php 
                $total_members = 0;
                foreach($branches as $b) {
                    $total_members += $b['member_count'];
                }
                echo number_format($total_members);
                ?>
            </p>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-filter" style="color: var(--accent-yellow);"></i> Filter Churches</h3>
    </div>
    <div class="card-body">
        <form method="GET" action="branches.php" class="filter-form">
            <input type="hidden" name="action" value="list">
            <div style="display: flex; gap: 1rem; align-items: flex-end; flex-wrap: wrap;">
                <div style="flex: 1; min-width: 200px;">
                    <label for="center_id" style="display: block; margin-bottom: 0.5rem; font-weight: 600;">Center</label>
                    <select name="center_id" id="center_id" class="form-control">
                        <option value="">All Centers</option>
                        <?php foreach($all_centers as $center): ?>
                        <option value="<?php echo $center['id']; ?>" <?php echo $center_filter == $center['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($center['center_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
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
                           placeholder="Search by name, code, district, pastor..."
                           value="<?php echo htmlspecialchars($search_term); ?>">
                </div>
                
                <div style="display: flex; gap: 0.5rem;">
                    <button type="submit" class="btn btn-primary" style="background-color: var(--secondary-green); border-color: var(--secondary-green);">
                        <i class="fas fa-search"></i> Filter
                    </button>
                    <a href="branches.php?action=list" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Clear
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-list" style="color: var(--accent-yellow);"></i> Churches List</h3>
        <div style="display: flex; gap: 0.5rem;">
            <a href="<?php echo $base_path; ?>/export/export.php?type=branches<?php echo $center_filter ? '&center_id=' . $center_filter : ''; ?>" class="btn btn-success btn-sm" style="background-color: var(--secondary-green); border-color: var(--secondary-green);">
                <i class="fas fa-file-csv"></i> Export CSV
            </a>
            <a href="<?php echo $base_path; ?>/import/upload.php?type=branches" class="btn btn-info btn-sm" style="background-color: var(--accent-yellow); border-color: var(--accent-yellow); color: var(--neutral-900);">
                <i class="fas fa-upload"></i> Import
            </a>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table" id="branches-table">
                <thead>
                    <tr>
                        <th>Church Details</th>
                        <th>Center</th>
                        <th>District/Circuit</th>
                        <th>Pastor</th>
                        <th>Members</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($branches as $branch_item): ?>
                    <tr>
                        <td>
                            <div style="font-weight: 700; color: var(--neutral-800);">
                                <?php echo htmlspecialchars($branch_item['branch_name']); ?>
                            </div>
                            <div style="font-size: 0.85rem; color: var(--neutral-500);">
                                <i class="fas fa-qrcode" style="color: var(--accent-yellow);"></i> 
                                <?php echo htmlspecialchars($branch_item['branch_code']); ?>
                            </div>
                        </td>
                        <td>
                            <span style="display: inline-flex; align-items: center; gap: 0.5rem;">
                                <i class="fas fa-building" style="color: var(--secondary-green);"></i>
                                <?php echo htmlspecialchars($branch_item['center_name']); ?>
                            </span>
                        </td>
                        <td>
                            <?php if(!empty($branch_item['district'])): ?>
                                <div><i class="fas fa-map-marker-alt" style="color: var(--secondary-green);"></i> <?php echo htmlspecialchars($branch_item['district']); ?></div>
                            <?php endif; ?>
                            <?php if(!empty($branch_item['circuit'])): ?>
                                <div style="font-size: 0.85rem; color: var(--neutral-500);">
                                    <i class="fas fa-route" style="color: var(--accent-yellow);"></i> <?php echo htmlspecialchars($branch_item['circuit']); ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if(!empty($branch_item['pastor_name'])): ?>
                                <i class="fas fa-user-tie" style="color: var(--secondary-green);"></i>
                                <?php echo htmlspecialchars($branch_item['pastor_name']); ?>
                            <?php else: ?>
                                <span style="color: var(--neutral-400);">Not assigned</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge" style="background-color: var(--secondary-green); color: white; padding: 0.5rem 0.75rem; border-radius: 4px;">
                                <i class="fas fa-users"></i> <?php echo $branch_item['member_count']; ?>
                            </span>
                        </td>
                        <td>
                            <?php if($branch_item['status'] == 'active'): ?>
                                <span class="badge badge-success" style="background-color: var(--secondary-green);">
                                    <i class="fas fa-circle" style="font-size: 0.75rem;"></i> Active
                                </span>
                            <?php else: ?>
                                <span class="badge badge-secondary" style="background-color: var(--neutral-400);">
                                    <i class="fas fa-circle" style="font-size: 0.75rem;"></i> Inactive
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="display: flex; gap: 0.5rem;">
                                <a href="branches.php?action=view&id=<?php echo $branch_item['id']; ?>" class="btn btn-sm btn-info" title="View" style="background-color: var(--secondary-green); border-color: var(--secondary-green);">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="branches.php?action=edit&id=<?php echo $branch_item['id']; ?>" class="btn btn-sm btn-warning" title="Edit" style="background-color: var(--accent-yellow); border-color: var(--accent-yellow); color: var(--neutral-900);">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <?php if(isAdmin()): ?>
                                <a href="branches.php?action=delete&id=<?php echo $branch_item['id']; ?>" 
                                   class="btn btn-sm btn-danger" 
                                   title="Delete"
                                   onclick="return confirm('⚠️ Are you sure you want to delete this church?\nThis action cannot be undone.')">
                                    <i class="fas fa-trash"></i>
                                </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if(empty($branches)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 3rem;">
                            <i class="fas fa-church" style="font-size: 3rem; color: var(--neutral-300); margin-bottom: 1rem;"></i>
                            <h3 style="color: var(--neutral-500);">No Churches Found</h3>
                            <p style="color: var(--neutral-400); margin-bottom: 1rem;">
                                <?php echo $search_term ? 'No results match your search criteria.' : 'Get started by adding your first church.'; ?>
                            </p>
                            <?php if(isAdmin() || isDistrictManager()): ?>
                            <a href="branches.php?action=add" class="btn btn-primary" style="background-color: var(--secondary-green); border-color: var(--secondary-green);">
                                <i class="fas fa-plus-circle"></i> Add New Church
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
    <h1><i class="fas fa-plus-circle" style="color: var(--secondary-green);"></i> <?php echo $action == 'add' ? 'Add New Church' : 'Edit Church'; ?></h1>
    <div>
        <?php if($action == 'edit' && $id > 0): ?>
        <a href="branches.php?action=view&id=<?php echo $id; ?>" class="btn btn-info" style="background-color: var(--secondary-green); border-color: var(--secondary-green);">
            <i class="fas fa-eye"></i> View Church
        </a>
        <?php endif; ?>
        <a href="branches.php?action=list" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Churches
        </a>
    </div>
</div>

<?php if(!empty($error)): ?>
    <div class="alert alert-error">
        <i class="fas fa-exclamation-circle"></i>
        <?php echo htmlspecialchars($error); ?>
    </div>
<?php endif; ?>

<?php if(empty($centers)): ?>
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle"></i>
        No centers found. Please <a href="<?php echo $base_path; ?>/centers/centers.php?action=add" style="color: var(--accent-yellow);">add a center</a> first.
    </div>
<?php else: ?>

<form method="POST" action="branches.php?action=<?php echo $action; ?><?php echo $id ? '&id=' . $id : ''; ?>">
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-church" style="color: var(--secondary-green);"></i> Church Information</h3>
            <?php if($action == 'edit'): ?>
            <span class="badge badge-info" style="background-color: var(--accent-yellow); color: var(--neutral-900);">Code: <?php echo htmlspecialchars($branch['branch_code']); ?></span>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <div class="form-group">
                <label for="center_id">
                    <i class="fas fa-building" style="color: var(--accent-yellow);"></i> Center <span style="color: #dc3545;">*</span>
                </label>
                <select id="center_id" name="center_id" class="form-control" required>
                    <option value="">-- Select Center --</option>
                    <?php foreach($centers as $center): ?>
                    <option value="<?php echo $center['id']; ?>" 
                        <?php 
                        if($action == 'edit') {
                            echo $center['id'] == ($branch['center_id'] ?? '') ? 'selected' : '';
                        } else {
                            echo (isset($form_data['center_id']) && $form_data['center_id'] == $center['id']) ? 'selected' : '';
                        }
                        ?>>
                        <?php echo htmlspecialchars($center['center_name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-row">
                <div class="form-group" style="flex: 1;">
                    <label for="branch_name">
                        <i class="fas fa-church" style="color: var(--accent-yellow);"></i> Church Name <span style="color: #dc3545;">*</span>
                    </label>
                    <input type="text" id="branch_name" name="branch_name" class="form-control" 
                           placeholder="Enter church name"
                           value="<?php 
                           if($action == 'edit') {
                               echo htmlspecialchars($branch['branch_name'] ?? '');
                           } else {
                               echo htmlspecialchars($form_data['branch_name'] ?? '');
                           }
                           ?>" required>
                </div>
                
                <div class="form-group" style="flex: 1;">
                    <label for="branch_code">
                        <i class="fas fa-qrcode" style="color: var(--accent-yellow);"></i> Church Code <span style="color: #dc3545;">*</span>
                    </label>
                    <input type="text" id="branch_code" name="branch_code" class="form-control" 
                           placeholder="e.g., MAB001"
                           value="<?php 
                           if($action == 'edit') {
                               echo htmlspecialchars($branch['branch_code'] ?? '');
                           } else {
                               echo htmlspecialchars($form_data['branch_code'] ?? '');
                           }
                           ?>" required>
                    <small style="color: var(--neutral-500);">Unique identifier for the church</small>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group" style="flex: 1;">
                    <label for="district">
                        <i class="fas fa-map-marker-alt" style="color: var(--secondary-green);"></i> District
                    </label>
                    <input type="text" id="district" name="district" class="form-control" 
                           placeholder="Enter district"
                           value="<?php 
                           if($action == 'edit') {
                               echo htmlspecialchars($branch['district'] ?? '');
                           } else {
                               echo htmlspecialchars($form_data['district'] ?? '');
                           }
                           ?>">
                </div>
                
                <div class="form-group" style="flex: 1;">
                    <label for="circuit">
                        <i class="fas fa-route" style="color: var(--accent-yellow);"></i> Circuit
                    </label>
                    <input type="text" id="circuit" name="circuit" class="form-control" 
                           placeholder="Enter circuit"
                           value="<?php 
                           if($action == 'edit') {
                               echo htmlspecialchars($branch['circuit'] ?? '');
                           } else {
                               echo htmlspecialchars($form_data['circuit'] ?? '');
                           }
                           ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label for="address">
                    <i class="fas fa-map-pin" style="color: var(--accent-yellow);"></i> Address
                </label>
                <textarea id="address" name="address" class="form-control" rows="2" 
                          placeholder="Enter complete address"><?php 
                          if($action == 'edit') {
                              echo htmlspecialchars($branch['address'] ?? '');
                          } else {
                              echo htmlspecialchars($form_data['address'] ?? '');
                          }
                          ?></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group" style="flex: 1;">
                    <label for="phone">
                        <i class="fas fa-phone" style="color: var(--secondary-green);"></i> Phone
                    </label>
                    <input type="tel" id="phone" name="phone" class="form-control" 
                           placeholder="e.g., +27 11 123 4567"
                           value="<?php 
                           if($action == 'edit') {
                               echo htmlspecialchars($branch['phone'] ?? '');
                           } else {
                               echo htmlspecialchars($form_data['phone'] ?? '');
                           }
                           ?>">
                </div>
                
                <div class="form-group" style="flex: 1;">
                    <label for="email">
                        <i class="fas fa-envelope" style="color: var(--accent-yellow);"></i> Email
                    </label>
                    <input type="email" id="email" name="email" class="form-control" 
                           placeholder="church@example.com"
                           value="<?php 
                           if($action == 'edit') {
                               echo htmlspecialchars($branch['email'] ?? '');
                           } else {
                               echo htmlspecialchars($form_data['email'] ?? '');
                           }
                           ?>">
                </div>
                
                <div class="form-group" style="flex: 1;">
                    <label for="founded_date">
                        <i class="fas fa-calendar" style="color: var(--secondary-green);"></i> Founded Date
                    </label>
                    <input type="date" id="founded_date" name="founded_date" class="form-control"
                           value="<?php 
                           if($action == 'edit') {
                               echo htmlspecialchars($branch['founded_date'] ?? '');
                           } else {
                               echo htmlspecialchars($form_data['founded_date'] ?? '');
                           }
                           ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group" style="flex: 1;">
                    <label for="pastor_name">
                        <i class="fas fa-user-tie" style="color: var(--secondary-green);"></i> Pastor Name
                    </label>
                    <input type="text" id="pastor_name" name="pastor_name" class="form-control" 
                           placeholder="Enter pastor's full name"
                           value="<?php 
                           if($action == 'edit') {
                               echo htmlspecialchars($branch['pastor_name'] ?? '');
                           } else {
                               echo htmlspecialchars($form_data['pastor_name'] ?? '');
                           }
                           ?>">
                </div>
                
                <div class="form-group" style="flex: 1;">
                    <label for="status">
                        <i class="fas fa-toggle-on" style="color: var(--accent-yellow);"></i> Status
                    </label>
                    <select id="status" name="status" class="form-control">
                        <option value="active" <?php 
                           if($action == 'edit') {
                               echo ($branch['status'] ?? '') == 'active' ? 'selected' : '';
                           } else {
                               echo (isset($form_data['status']) && $form_data['status'] == 'active') ? 'selected' : '';
                           }
                        ?>>Active</option>
                        <option value="inactive" <?php 
                           if($action == 'edit') {
                               echo ($branch['status'] ?? '') == 'inactive' ? 'selected' : '';
                           } else {
                               echo (isset($form_data['status']) && $form_data['status'] == 'inactive') ? 'selected' : '';
                           }
                        ?>>Inactive</option>
                    </select>
                </div>
            </div>
        </div>
    </div>
    
    <div style="display: flex; gap: 1rem; margin-top: 1rem;">
        <button type="submit" class="btn btn-primary" style="padding: 1rem 2rem; background-color: var(--secondary-green); border-color: var(--secondary-green);">
            <i class="fas fa-save"></i> <?php echo $action == 'add' ? 'Save Church' : 'Update Church'; ?>
        </button>
        <a href="branches.php?action=list" class="btn btn-secondary" style="padding: 1rem 2rem;">
            <i class="fas fa-times"></i> Cancel
        </a>
    </div>
</form>

<?php endif; ?>

<?php elseif($action == 'view' && $id > 0 && $view_branch): ?>
<!-- VIEW SINGLE CHURCH -->
<div class="page-header">
    <h1>
        <i class="fas fa-church" style="color: var(--secondary-green);"></i>
        Church Profile
    </h1>
    <div style="display: flex; gap: 0.5rem;">
        <a href="branches.php?action=edit&id=<?php echo $view_branch['id']; ?>" class="btn btn-warning" style="background-color: var(--accent-yellow); border-color: var(--accent-yellow); color: var(--neutral-900);">
            <i class="fas fa-edit"></i> Edit Church
        </a>
        <a href="branches.php?action=list<?php echo isset($view_branch['center_id']) ? '&center_id=' . $view_branch['center_id'] : ''; ?>" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Churches
        </a>
    </div>
</div>

<!-- Church Profile Header -->
<div style="background: linear-gradient(135deg, var(--secondary-green), #0f766e); border-radius: var(--radius-xl); padding: 2.5rem; margin-bottom: 2rem; color: white;">
    <div style="display: flex; gap: 2rem; align-items: center; flex-wrap: wrap;">
        <!-- Church Icon -->
        <div style="width: 120px; height: 120px; background: linear-gradient(135deg, var(--accent-yellow), #e6b800); border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 4px solid rgba(255,255,255,0.2);">
            <i class="fas fa-church" style="font-size: 3rem; color: var(--neutral-900);"></i>
        </div>
        
        <!-- Church Info -->
        <div style="flex: 1;">
            <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 0.5rem; flex-wrap: wrap;">
                <h1 style="font-size: 2.5rem; margin: 0;"><?php echo htmlspecialchars($view_branch['branch_name']); ?></h1>
                <span class="badge" style="background: var(--accent-yellow); color: var(--neutral-900); font-weight: 600;">
                    <?php echo ucfirst($view_branch['status'] ?? 'active'); ?>
                </span>
            </div>
            
            <div style="display: flex; gap: 2rem; margin-bottom: 1rem; flex-wrap: wrap;">
                <div>
                    <div style="color: rgba(255,255,255,0.8); font-size: 0.875rem;">Church Code</div>
                    <div style="font-size: 1.25rem; font-weight: 600;"><?php echo htmlspecialchars($view_branch['branch_code']); ?></div>
                </div>
                <?php if(!empty($view_branch['center_name'])): ?>
                <div>
                    <div style="color: rgba(255,255,255,0.8); font-size: 0.875rem;">Center</div>
                    <div style="font-size: 1.25rem; font-weight: 600;"><?php echo htmlspecialchars($view_branch['center_name']); ?></div>
                </div>
                <?php endif; ?>
                <?php if($church_age): ?>
                <div>
                    <div style="color: rgba(255,255,255,0.8); font-size: 0.875rem;">Church Age</div>
                    <div style="font-size: 1.25rem; font-weight: 600;"><?php echo $church_age; ?></div>
                </div>
                <?php endif; ?>
            </div>
            
            <div style="display: flex; gap: 1.5rem; color: rgba(255,255,255,0.9); flex-wrap: wrap;">
                <?php if(!empty($view_branch['district'])): ?>
                <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($view_branch['district']); ?></span>
                <?php endif; ?>
                <?php if(!empty($view_branch['circuit'])): ?>
                <span><i class="fas fa-route"></i> <?php echo htmlspecialchars($view_branch['circuit']); ?></span>
                <?php endif; ?>
                <?php if(!empty($view_branch['pastor_name'])): ?>
                <span><i class="fas fa-user-tie"></i> Pastor: <?php echo htmlspecialchars($view_branch['pastor_name']); ?></span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Statistics Grid -->
<div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.5rem; margin-bottom: 2rem;">
    <div style="background: white; border-radius: var(--radius-lg); padding: 1.5rem; box-shadow: var(--shadow-sm); display: flex; align-items: center; gap: 1rem;">
        <div style="width: 60px; height: 60px; background: rgba(40, 167, 69, 0.1); border-radius: var(--radius-md); display: flex; align-items: center; justify-content: center;">
            <i class="fas fa-users" style="font-size: 1.5rem; color: var(--secondary-green);"></i>
        </div>
        <div>
            <h3 style="margin: 0; font-size: 0.875rem; color: var(--neutral-500);">Total Members</h3>
            <p style="margin: 0; font-size: 2rem; font-weight: 700; color: var(--secondary-green);"><?php echo number_format($stats['total_members'] ?? 0); ?></p>
        </div>
    </div>
    
    <div style="background: white; border-radius: var(--radius-lg); padding: 1.5rem; box-shadow: var(--shadow-sm); display: flex; align-items: center; gap: 1rem;">
        <div style="width: 60px; height: 60px; background: rgba(40, 167, 69, 0.1); border-radius: var(--radius-md); display: flex; align-items: center; justify-content: center;">
            <i class="fas fa-check-circle" style="font-size: 1.5rem; color: var(--secondary-green);"></i>
        </div>
        <div>
            <h3 style="margin: 0; font-size: 0.875rem; color: var(--neutral-500);">Active Members</h3>
            <p style="margin: 0; font-size: 2rem; font-weight: 700; color: var(--secondary-green);"><?php echo number_format($stats['active_count'] ?? 0); ?></p>
            <small style="color: var(--neutral-500);"><?php echo ($stats['total_members'] ?? 0) > 0 ? round((($stats['active_count'] ?? 0) / $stats['total_members']) * 100, 1) : 0; ?>% active</small>
        </div>
    </div>
    
    <div style="background: white; border-radius: var(--radius-lg); padding: 1.5rem; box-shadow: var(--shadow-sm); display: flex; align-items: center; gap: 1rem;">
        <div style="width: 60px; height: 60px; background: rgba(255, 193, 7, 0.1); border-radius: var(--radius-md); display: flex; align-items: center; justify-content: center;">
            <i class="fas fa-water" style="font-size: 1.5rem; color: var(--accent-yellow);"></i>
        </div>
        <div>
            <h3 style="margin: 0; font-size: 0.875rem; color: var(--neutral-500);">Baptized</h3>
            <p style="margin: 0; font-size: 2rem; font-weight: 700; color: var(--accent-yellow);"><?php echo number_format($stats['baptized_count'] ?? 0); ?></p>
        </div>
    </div>
    
    <div style="background: white; border-radius: var(--radius-lg); padding: 1.5rem; box-shadow: var(--shadow-sm); display: flex; align-items: center; gap: 1rem;">
        <div style="width: 60px; height: 60px; background: rgba(255, 193, 7, 0.1); border-radius: var(--radius-md); display: flex; align-items: center; justify-content: center;">
            <i class="fas fa-user-plus" style="font-size: 1.5rem; color: var(--accent-yellow);"></i>
        </div>
        <div>
            <h3 style="margin: 0; font-size: 0.875rem; color: var(--neutral-500);">New Members (30d)</h3>
            <p style="margin: 0; font-size: 2rem; font-weight: 700; color: var(--accent-yellow);"><?php echo number_format($stats['new_members_30d'] ?? 0); ?></p>
        </div>
    </div>
</div>

<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem; margin-bottom: 2rem;">
    <!-- Church Details -->
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-info-circle" style="color: var(--secondary-green);"></i> Church Information</h3>
        </div>
        <div class="card-body">
            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 1.5rem;">
                <div>
                    <h4 style="color: var(--neutral-500); margin-bottom: 1rem; font-size: 0.875rem; text-transform: uppercase; letter-spacing: 1px;">
                        <i class="fas fa-map-marker-alt" style="color: var(--secondary-green);"></i> Location
                    </h4>
                    <table style="width: 100%;">
                        <?php if(!empty($view_branch['district'])): ?>
                        <tr>
                            <td style="padding: 0.5rem 0; color: var(--neutral-500);">District:</td>
                            <td style="padding: 0.5rem 0; font-weight: 500;"><?php echo htmlspecialchars($view_branch['district']); ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if(!empty($view_branch['circuit'])): ?>
                        <tr>
                            <td style="padding: 0.5rem 0; color: var(--neutral-500);">Circuit:</td>
                            <td style="padding: 0.5rem 0; font-weight: 500;"><?php echo htmlspecialchars($view_branch['circuit']); ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if(!empty($view_branch['address'])): ?>
                        <tr>
                            <td style="padding: 0.5rem 0; color: var(--neutral-500);">Address:</td>
                            <td style="padding: 0.5rem 0; font-weight: 500;"><?php echo nl2br(htmlspecialchars($view_branch['address'])); ?></td>
                        </tr>
                        <?php endif; ?>
                    </table>
                </div>
                
                <div>
                    <h4 style="color: var(--neutral-500); margin-bottom: 1rem; font-size: 0.875rem; text-transform: uppercase; letter-spacing: 1px;">
                        <i class="fas fa-address-book" style="color: var(--accent-yellow);"></i> Contact
                    </h4>
                    <table style="width: 100%;">
                        <?php if(!empty($view_branch['phone'])): ?>
                        <tr>
                            <td style="padding: 0.5rem 0; color: var(--neutral-500);">Phone:</td>
                            <td style="padding: 0.5rem 0; font-weight: 500;">
                                <a href="tel:<?php echo htmlspecialchars($view_branch['phone']); ?>" style="color: var(--secondary-green); text-decoration: none;">
                                    <?php echo htmlspecialchars($view_branch['phone']); ?>
                                </a>
                            </td>
                        </tr>
                        <?php endif; ?>
                        <?php if(!empty($view_branch['email'])): ?>
                        <tr>
                            <td style="padding: 0.5rem 0; color: var(--neutral-500);">Email:</td>
                            <td style="padding: 0.5rem 0; font-weight: 500;">
                                <a href="mailto:<?php echo htmlspecialchars($view_branch['email']); ?>" style="color: var(--secondary-green); text-decoration: none;">
                                    <?php echo htmlspecialchars($view_branch['email']); ?>
                                </a>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
            
            <?php if(!empty($view_branch['founded_date'])): ?>
            <div style="margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid var(--neutral-200);">
                <div style="display: flex; align-items: center; gap: 1rem;">
                    <div style="width: 50px; height: 50px; background: var(--neutral-100); border-radius: var(--radius-md); display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-calendar-alt" style="font-size: 1.5rem; color: var(--secondary-green);"></i>
                    </div>
                    <div>
                        <div style="color: var(--neutral-500); font-size: 0.875rem;">Founded Date</div>
                        <div style="font-size: 1.25rem; font-weight: 600; color: var(--secondary-green);"><?php echo date('F d, Y', strtotime($view_branch['founded_date'])); ?></div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Gender Distribution Card -->
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-venus-mars" style="color: var(--accent-yellow);"></i> Gender Distribution</h3>
        </div>
        <div class="card-body">
            <?php
            $total = $stats['total_members'] ?? 0;
            $male = $stats['male_count'] ?? 0;
            $female = $stats['female_count'] ?? 0;
            $male_percentage = $total > 0 ? round(($male / $total) * 100, 1) : 0;
            $female_percentage = $total > 0 ? round(($female / $total) * 100, 1) : 0;
            ?>
            
            <div style="display: flex; justify-content: space-around; margin-bottom: 1.5rem;">
                <div style="text-align: center;">
                    <div style="font-size: 2.5rem; font-weight: 700; color: var(--secondary-green);"><?php echo number_format($male); ?></div>
                    <div style="color: var(--neutral-500);">Male</div>
                    <div style="font-size: 0.875rem; color: var(--neutral-400);"><?php echo $male_percentage; ?>%</div>
                </div>
                <div style="width: 1px; background: var(--neutral-200);"></div>
                <div style="text-align: center;">
                    <div style="font-size: 2.5rem; font-weight: 700; color: var(--accent-yellow);"><?php echo number_format($female); ?></div>
                    <div style="color: var(--neutral-500);">Female</div>
                    <div style="font-size: 0.875rem; color: var(--neutral-400);"><?php echo $female_percentage; ?>%</div>
                </div>
            </div>
            
            <div style="height: 10px; background: var(--neutral-200); border-radius: 5px; overflow: hidden;">
                <div style="width: <?php echo $male_percentage; ?>%; height: 100%; background: var(--secondary-green); float: left;"></div>
                <div style="width: <?php echo $female_percentage; ?>%; height: 100%; background: var(--accent-yellow); float: left;"></div>
            </div>
            
            <?php if($total == 0): ?>
            <div style="text-align: center; padding: 1rem; color: var(--neutral-500);">
                <i class="fas fa-users"></i> No member data available
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Recent Members -->
<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-user-friends" style="color: var(--accent-yellow);"></i> Recent Members</h3>
        <?php if($stats['total_members'] > 0): ?>
        <a href="<?php echo $base_path; ?>/members/members.php?branch_id=<?php echo $view_branch['id']; ?>" class="btn btn-sm btn-info" style="background-color: var(--secondary-green); border-color: var(--secondary-green);">
            <i class="fas fa-users"></i> View All Members
        </a>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <?php if($recent_members && count($recent_members) > 0): ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr style="background: var(--neutral-100);">
                        <th>Member Number</th>
                        <th>Name</th>
                        <th>Contact</th>
                        <th>Baptism Status</th>
                        <th>Join Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($recent_members as $member): ?>
                    <tr>
                        <td>
                            <span style="font-weight: 600; color: var(--secondary-green);">
                                <?php echo htmlspecialchars($member['member_number']); ?>
                            </span>
                        </td>
                        <td>
                            <div style="font-weight: 600;">
                                <?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?>
                            </div>
                        </td>
                        <td>
                            <?php if(!empty($member['phone'])): ?>
                            <div><i class="fas fa-phone" style="color: var(--secondary-green);"></i> <?php echo htmlspecialchars($member['phone']); ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($member['baptism_status'] == 'baptized'): ?>
                                <span class="badge badge-success" style="background-color: var(--secondary-green);">
                                    <i class="fas fa-check-circle"></i> Baptized
                                </span>
                            <?php else: ?>
                                <span class="badge badge-warning" style="background-color: var(--accent-yellow); color: var(--neutral-900);">
                                    <i class="fas fa-clock"></i> <?php echo ucfirst($member['baptism_status'] ?? 'Pending'); ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo date('d M Y', strtotime($member['join_date'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div style="text-align: center; padding: 3rem;">
            <i class="fas fa-users" style="font-size: 3rem; color: var(--neutral-300); margin-bottom: 1rem;"></i>
            <h3 style="color: var(--neutral-500);">No Members Yet</h3>
            <p style="color: var(--neutral-400); margin-bottom: 1.5rem;">This church doesn't have any members yet.</p>
            <a href="<?php echo $base_path; ?>/members/members.php?action=add&branch_id=<?php echo $view_branch['id']; ?>" class="btn btn-primary" style="background-color: var(--secondary-green); border-color: var(--secondary-green);">
                <i class="fas fa-user-plus"></i> Add First Member
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Quick Actions Card -->
<div class="card" style="margin-top: 1.5rem;">
    <div class="card-header">
        <h3><i class="fas fa-bolt" style="color: var(--accent-yellow);"></i> Quick Actions</h3>
    </div>
    <div class="card-body">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 0.75rem;">
            <a href="<?php echo $base_path; ?>/members/members.php?action=add&branch_id=<?php echo $view_branch['id']; ?>" class="btn btn-primary" style="display: flex; align-items: center; justify-content: center; gap: 0.5rem; background-color: var(--secondary-green); border-color: var(--secondary-green);">
                <i class="fas fa-user-plus"></i> Add Member
            </a>
            <a href="branches.php?action=edit&id=<?php echo $view_branch['id']; ?>" class="btn btn-warning" style="display: flex; align-items: center; justify-content: center; gap: 0.5rem; background-color: var(--accent-yellow); border-color: var(--accent-yellow); color: var(--neutral-900);">
                <i class="fas fa-edit"></i> Edit Church
            </a>
            <a href="<?php echo $base_path; ?>/reports/index.php?type=branch&id=<?php echo $view_branch['id']; ?>" class="btn btn-info" style="display: flex; align-items: center; justify-content: center; gap: 0.5rem; background-color: var(--secondary-green); border-color: var(--secondary-green);">
                <i class="fas fa-chart-line"></i> View Reports
            </a>
            <?php if(isAdmin()): ?>
            <a href="branches.php?action=delete&id=<?php echo $view_branch['id']; ?>" 
               class="btn btn-danger" 
               style="display: flex; align-items: center; justify-content: center; gap: 0.5rem;"
               onclick="return confirm('⚠️ Are you sure you want to delete this church?\nThis action cannot be undone.')">
                <i class="fas fa-trash"></i> Delete Church
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php else: ?>
<!-- Default redirect to list -->
<?php header("Location: branches.php?action=list"); exit(); ?>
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