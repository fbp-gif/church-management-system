<?php
// modules/members/members.php - Combined member management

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
                // Get branch_id before deleting
                $branch_query = $db->prepare("SELECT branch_id FROM members WHERE id = :id");
                $branch_query->bindParam(':id', $delete_id);
                $branch_query->execute();
                $member = $branch_query->fetch(PDO::FETCH_ASSOC);
                
                if($member) {
                    $query = "DELETE FROM members WHERE id = :id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':id', $delete_id);
                    
                    if($stmt->execute()) {
                        // Check if membership_count column exists
                        try {
                            $check_column = $db->query("SHOW COLUMNS FROM branches LIKE 'membership_count'");
                            if($check_column && $check_column->rowCount() > 0) {
                                // Update membership count
                                $update = "UPDATE branches SET membership_count = GREATEST(IFNULL(membership_count, 1) - 1, 0) WHERE id = :branch_id";
                                $update_stmt = $db->prepare($update);
                                $update_stmt->bindParam(':branch_id', $member['branch_id']);
                                $update_stmt->execute();
                            }
                        } catch(Exception $e) {
                            // Column doesn't exist, skip update
                        }
                        
                        $message = "Member deleted successfully!";
                    }
                }
            } catch(PDOException $e) {
                $error = "Error deleting member: " . $e->getMessage();
            }
        }
        // Redirect to list view after delete
        header("Location: members.php?action=list&msg=deleted");
        exit();
    }

    // Handle form submissions for add/edit
    $form_data = [];
    $member = [];

    if ($action == 'edit' && $id > 0) {
        // Get member details for editing
        $query = "SELECT * FROM members WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $member = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if(!$member) {
            header("Location: members.php?action=list");
            exit();
        }
    }

    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $branch_id = trim($_POST['branch_id'] ?? '');
        $member_number = trim($_POST['member_number'] ?? '');
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $middle_name = trim($_POST['middle_name'] ?? '');
        $date_of_birth = !empty($_POST['date_of_birth']) ? $_POST['date_of_birth'] : null;
        $gender = trim($_POST['gender'] ?? '');
        $marital_status = trim($_POST['marital_status'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $occupation = trim($_POST['occupation'] ?? '');
        $baptism_status = trim($_POST['baptism_status'] ?? 'pending');
        $baptism_date = !empty($_POST['baptism_date']) ? $_POST['baptism_date'] : null;
        $join_date = !empty($_POST['join_date']) ? $_POST['join_date'] : date('Y-m-d');
        $status = trim($_POST['status'] ?? 'active');
        $form_data = $_POST;
        
        // Validation
        if(empty($branch_id)) {
            $error = "Please select a church!";
        } elseif(empty($member_number)) {
            $error = "Member number is required!";
        } elseif(empty($first_name)) {
            $error = "First name is required!";
        } elseif(empty($last_name)) {
            $error = "Last name is required!";
        } else {
            if ($action == 'add') {
                // Check if member number already exists
                $check = $db->prepare("SELECT id FROM members WHERE member_number = :number");
                $check->bindParam(':number', $member_number);
                $check->execute();
                
                if($check->rowCount() > 0) {
                    $error = "Member number already exists!";
                } else {
                    try {
                        $query = "INSERT INTO members (branch_id, member_number, first_name, last_name, middle_name, 
                                  date_of_birth, gender, marital_status, phone, email, address, occupation, 
                                  baptism_status, baptism_date, join_date, status, created_at) 
                                  VALUES (:branch_id, :member_number, :first_name, :last_name, :middle_name, 
                                  :date_of_birth, :gender, :marital_status, :phone, :email, :address, :occupation, 
                                  :baptism_status, :baptism_date, :join_date, :status, NOW())";
                        
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(':branch_id', $branch_id);
                        $stmt->bindParam(':member_number', $member_number);
                        $stmt->bindParam(':first_name', $first_name);
                        $stmt->bindParam(':last_name', $last_name);
                        $stmt->bindParam(':middle_name', $middle_name);
                        $stmt->bindParam(':date_of_birth', $date_of_birth);
                        $stmt->bindParam(':gender', $gender);
                        $stmt->bindParam(':marital_status', $marital_status);
                        $stmt->bindParam(':phone', $phone);
                        $stmt->bindParam(':email', $email);
                        $stmt->bindParam(':address', $address);
                        $stmt->bindParam(':occupation', $occupation);
                        $stmt->bindParam(':baptism_status', $baptism_status);
                        $stmt->bindParam(':baptism_date', $baptism_date);
                        $stmt->bindParam(':join_date', $join_date);
                        $stmt->bindParam(':status', $status);
                        
                        if($stmt->execute()) {
                            // Check if membership_count column exists
                            try {
                                $check_column = $db->query("SHOW COLUMNS FROM branches LIKE 'membership_count'");
                                if($check_column && $check_column->rowCount() > 0) {
                                    // Update membership count in branch
                                    $update = "UPDATE branches SET membership_count = IFNULL(membership_count, 0) + 1 WHERE id = :branch_id";
                                    $update_stmt = $db->prepare($update);
                                    $update_stmt->bindParam(':branch_id', $branch_id);
                                    $update_stmt->execute();
                                }
                            } catch(Exception $e) {
                                // Column doesn't exist, skip update
                            }
                            
                            header("Location: members.php?action=list&msg=added");
                            exit();
                        }
                    } catch(PDOException $e) {
                        $error = "Error adding member: " . $e->getMessage();
                    }
                }
            } elseif ($action == 'edit' && $id > 0) {
                // Check if member number already exists (excluding current member)
                $check = $db->prepare("SELECT id FROM members WHERE member_number = :number AND id != :id");
                $check->bindParam(':number', $member_number);
                $check->bindParam(':id', $id);
                $check->execute();
                
                if($check->rowCount() > 0) {
                    $error = "Member number already exists!";
                } else {
                    try {
                        // Check if membership_count column exists before updating counts
                        $column_check = $db->query("SHOW COLUMNS FROM branches LIKE 'membership_count'");
                        $has_membership_count = $column_check && $column_check->rowCount() > 0;
                        
                        // If branch changed, update counts
                        if($has_membership_count && $branch_id != $member['branch_id']) {
                            // Decrement old branch count
                            $old_update = "UPDATE branches SET membership_count = GREATEST(IFNULL(membership_count, 1) - 1, 0) WHERE id = :old_id";
                            $old_stmt = $db->prepare($old_update);
                            $old_stmt->bindParam(':old_id', $member['branch_id']);
                            $old_stmt->execute();
                            
                            // Increment new branch count
                            $new_update = "UPDATE branches SET membership_count = IFNULL(membership_count, 0) + 1 WHERE id = :new_id";
                            $new_stmt = $db->prepare($new_update);
                            $new_stmt->bindParam(':new_id', $branch_id);
                            $new_stmt->execute();
                        }
                        
                        $query = "UPDATE members SET 
                                  branch_id = :branch_id,
                                  member_number = :member_number,
                                  first_name = :first_name,
                                  last_name = :last_name,
                                  middle_name = :middle_name,
                                  date_of_birth = :date_of_birth,
                                  gender = :gender,
                                  marital_status = :marital_status,
                                  phone = :phone,
                                  email = :email,
                                  address = :address,
                                  occupation = :occupation,
                                  baptism_status = :baptism_status,
                                  baptism_date = :baptism_date,
                                  join_date = :join_date,
                                  status = :status,
                                  updated_at = NOW()
                                  WHERE id = :id";
                        
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(':branch_id', $branch_id);
                        $stmt->bindParam(':member_number', $member_number);
                        $stmt->bindParam(':first_name', $first_name);
                        $stmt->bindParam(':last_name', $last_name);
                        $stmt->bindParam(':middle_name', $middle_name);
                        $stmt->bindParam(':date_of_birth', $date_of_birth);
                        $stmt->bindParam(':gender', $gender);
                        $stmt->bindParam(':marital_status', $marital_status);
                        $stmt->bindParam(':phone', $phone);
                        $stmt->bindParam(':email', $email);
                        $stmt->bindParam(':address', $address);
                        $stmt->bindParam(':occupation', $occupation);
                        $stmt->bindParam(':baptism_status', $baptism_status);
                        $stmt->bindParam(':baptism_date', $baptism_date);
                        $stmt->bindParam(':join_date', $join_date);
                        $stmt->bindParam(':status', $status);
                        $stmt->bindParam(':id', $id);
                        
                        if($stmt->execute()) {
                            header("Location: members.php?action=list&msg=updated");
                            exit();
                        } else {
                            $error = "Error updating member!";
                        }
                    } catch(PDOException $e) {
                        $error = "Database error: " . $e->getMessage();
                    }
                }
            }
        }
    }

    // Get all active branches for dropdown
    try {
        $branches = $db->query("SELECT b.*, c.center_name, c.id as center_id 
                                FROM branches b 
                                JOIN centers c ON b.center_id = c.id 
                                WHERE b.status = 'active' 
                                ORDER BY c.center_name, b.branch_name")->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        $branches = [];
        if (empty($error)) $error = "Error loading branches: " . $e->getMessage();
    }

    // Get filters for list view
    $branch_filter = isset($_GET['branch_id']) && !empty($_GET['branch_id']) ? filter_var($_GET['branch_id'], FILTER_VALIDATE_INT) : '';
    $status_filter = isset($_GET['status']) && !empty($_GET['status']) ? $_GET['status'] : '';
    $search_term = isset($_GET['search']) ? trim($_GET['search']) : '';

    // Get all centers and branches for filters
    try {
        $centers = $db->query("SELECT id, center_name FROM centers ORDER BY center_name")->fetchAll(PDO::FETCH_ASSOC);
        $all_branches = $db->query("SELECT id, branch_name, center_id FROM branches ORDER BY branch_name")->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        $centers = [];
        $all_branches = [];
    }

    // Build query for members list
    $query = "SELECT m.*, b.branch_name, c.center_name 
              FROM members m 
              JOIN branches b ON m.branch_id = b.id 
              JOIN centers c ON b.center_id = c.id 
              WHERE 1=1";

    $params = [];

    if(!empty($branch_filter)) {
        $query .= " AND m.branch_id = :branch_id";
        $params[':branch_id'] = $branch_filter;
    }

    if(!empty($status_filter)) {
        $query .= " AND m.status = :status";
        $params[':status'] = $status_filter;
    }

    if(!empty($search_term)) {
        $query .= " AND (m.member_number LIKE :search1 
                         OR m.first_name LIKE :search2 
                         OR m.last_name LIKE :search3 
                         OR m.phone LIKE :search4)";
        $search_param = '%' . $search_term . '%';
        $params[':search1'] = $search_param;
        $params[':search2'] = $search_param;
        $params[':search3'] = $search_param;
        $params[':search4'] = $search_param;
    }

    $query .= " ORDER BY m.last_name, m.first_name";

    try {
        $stmt = $db->prepare($query);
        foreach($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        $members = [];
        if (empty($error)) $error = "Error loading members: " . $e->getMessage();
    }

    // If viewing a single member, get detailed info
    $view_member = null;
    $age = '';
    $timeline = [];
    
    if ($action == 'view' && $id > 0) {
        $view_query = "SELECT m.*, b.branch_name, b.branch_code, b.pastor_name as church_pastor, 
                             c.center_name, c.center_code, c.id as center_id 
                      FROM members m 
                      JOIN branches b ON m.branch_id = b.id 
                      JOIN centers c ON b.center_id = c.id 
                      WHERE m.id = :id";
        $view_stmt = $db->prepare($view_query);
        $view_stmt->bindParam(':id', $id);
        $view_stmt->execute();
        $view_member = $view_stmt->fetch(PDO::FETCH_ASSOC);
        
        if(!$view_member) {
            header("Location: members.php?action=list");
            exit();
        }
        
        // Calculate age
        if($view_member['date_of_birth']) {
            try {
                $birthday = new DateTime($view_member['date_of_birth']);
                $today = new DateTime();
                $age = $birthday->diff($today)->y;
            } catch(Exception $e) {
                $age = '';
            }
        }
        
        // Get membership timeline
        try {
            $timeline_query = "SELECT 'Joined' as event, join_date as event_date FROM members WHERE id = :id
                               UNION ALL
                               SELECT 'Baptized' as event, baptism_date FROM members WHERE id = :id AND baptism_date IS NOT NULL
                               ORDER BY event_date DESC";
            $timeline_stmt = $db->prepare($timeline_query);
            $timeline_stmt->bindParam(':id', $id);
            $timeline_stmt->execute();
            $timeline = $timeline_stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            $timeline = [];
        }
    }

    // Set the correct include paths based on how the file is accessed
    if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
        // Accessed directly
        include_once $base_path . '/includes/header.php';
        include_once $base_path . '/includes/sidebar.php';
        $home_url = 'modules/members/';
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
    <h1><i class="fas fa-users" style="color: var(--secondary-green);"></i> Members Management</h1>
    <a href="members.php?action=add" class="btn btn-primary" style="background-color: var(--secondary-green); border-color: var(--secondary-green);">
        <i class="fas fa-user-plus"></i> Add New Member
    </a>
</div>

<?php if(isset($_GET['msg'])): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i>
        <?php 
            if($_GET['msg'] == 'added') echo "Member added successfully!";
            if($_GET['msg'] == 'updated') echo "Member updated successfully!";
            if($_GET['msg'] == 'deleted') echo "Member deleted successfully!";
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
            <i class="fas fa-users"></i>
        </div>
        <div class="stat-details">
            <h3>Total Members</h3>
            <p class="stat-number"><?php echo count($members); ?></p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon" style="background-color: var(--accent-yellow);">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="stat-details">
            <h3>Active Members</h3>
            <p class="stat-number">
                <?php 
                $active_count = 0;
                foreach($members as $m) {
                    if($m['status'] == 'active') $active_count++;
                }
                echo $active_count;
                ?>
            </p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon" style="background-color: var(--secondary-green);">
            <i class="fas fa-water"></i>
        </div>
        <div class="stat-details">
            <h3>Baptized</h3>
            <p class="stat-number">
                <?php 
                $baptized_count = 0;
                foreach($members as $m) {
                    if($m['baptism_status'] == 'baptized') $baptized_count++;
                }
                echo $baptized_count;
                ?>
            </p>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-filter" style="color: var(--accent-yellow);"></i> Filter Members</h3>
    </div>
    <div class="card-body">
        <form method="GET" action="members.php" class="filter-form">
            <input type="hidden" name="action" value="list">
            <div style="display: flex; gap: 1rem; align-items: flex-end; flex-wrap: wrap;">
                <div style="flex: 2; min-width: 250px;">
                    <label for="branch_id" style="display: block; margin-bottom: 0.5rem; font-weight: 600;">Church</label>
                    <select name="branch_id" id="branch_id" class="form-control">
                        <option value="">All Churches</option>
                        <?php foreach($centers as $center): ?>
                            <optgroup label="<?php echo htmlspecialchars($center['center_name']); ?>">
                                <?php foreach($all_branches as $branch): ?>
                                    <?php if($branch['center_id'] == $center['id']): ?>
                                    <option value="<?php echo $branch['id']; ?>" <?php echo $branch_filter == $branch['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($branch['branch_name']); ?>
                                    </option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div style="flex: 1; min-width: 150px;">
                    <label for="status" style="display: block; margin-bottom: 0.5rem; font-weight: 600;">Status</label>
                    <select name="status" id="status" class="form-control">
                        <option value="">All Status</option>
                        <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $status_filter == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        <option value="transferred" <?php echo $status_filter == 'transferred' ? 'selected' : ''; ?>>Transferred</option>
                        <option value="deceased" <?php echo $status_filter == 'deceased' ? 'selected' : ''; ?>>Deceased</option>
                    </select>
                </div>
                
                <div style="flex: 2; min-width: 200px;">
                    <label for="search" style="display: block; margin-bottom: 0.5rem; font-weight: 600;">Search</label>
                    <input type="text" id="search" name="search" class="form-control" 
                           placeholder="Search by name, number, phone..."
                           value="<?php echo htmlspecialchars($search_term); ?>">
                </div>
                
                <div style="display: flex; gap: 0.5rem;">
                    <button type="submit" class="btn btn-primary" style="background-color: var(--secondary-green); border-color: var(--secondary-green);">
                        <i class="fas fa-search"></i> Filter
                    </button>
                    <a href="members.php?action=list" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Clear
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-list" style="color: var(--accent-yellow);"></i> Members List</h3>
        <div style="display: flex; gap: 0.5rem;">
            <a href="<?php echo $base_path; ?>/export/export.php?type=members<?php echo $branch_filter ? '&branch_id=' . $branch_filter : ''; ?>" class="btn btn-success btn-sm" style="background-color: var(--secondary-green); border-color: var(--secondary-green);">
                <i class="fas fa-file-csv"></i> Export CSV
            </a>
            <a href="<?php echo $base_path; ?>/import/upload.php?type=members" class="btn btn-info btn-sm" style="background-color: var(--accent-yellow); border-color: var(--accent-yellow); color: var(--neutral-900);">
                <i class="fas fa-upload"></i> Import
            </a>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table" id="members-table">
                <thead>
                    <tr>
                        <th>Member #</th>
                        <th>Name</th>
                        <th>Church & Center</th>
                        <th>Contact</th>
                        <th>Baptism</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($members as $member_item): ?>
                    <tr>
                        <td>
                            <span style="font-weight: 700; color: var(--secondary-green);">
                                <?php echo htmlspecialchars($member_item['member_number']); ?>
                            </span>
                        </td>
                        <td>
                            <div style="font-weight: 700; color: var(--neutral-800);">
                                <?php echo htmlspecialchars($member_item['first_name'] . ' ' . $member_item['last_name']); ?>
                            </div>
                            <?php if(!empty($member_item['middle_name'])): ?>
                                <div style="font-size: 0.75rem; color: var(--neutral-500);">
                                    <?php echo htmlspecialchars($member_item['middle_name']); ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="font-weight: 600;">
                                <i class="fas fa-church" style="color: var(--accent-yellow);"></i>
                                <?php echo htmlspecialchars($member_item['branch_name']); ?>
                            </div>
                            <div style="font-size: 0.75rem; color: var(--neutral-500);">
                                <i class="fas fa-building" style="color: var(--secondary-green);"></i>
                                <?php echo htmlspecialchars($member_item['center_name']); ?>
                            </div>
                        </td>
                        <td>
                            <?php if(!empty($member_item['phone'])): ?>
                                <div style="font-size: 0.875rem;">
                                    <i class="fas fa-phone" style="color: var(--secondary-green);"></i>
                                    <?php echo htmlspecialchars($member_item['phone']); ?>
                                </div>
                            <?php endif; ?>
                            <?php if(!empty($member_item['email'])): ?>
                                <div style="font-size: 0.75rem; color: var(--neutral-500);">
                                    <i class="fas fa-envelope"></i>
                                    <?php echo htmlspecialchars($member_item['email']); ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($member_item['baptism_status'] == 'baptized'): ?>
                                <span class="badge badge-success" style="background-color: var(--secondary-green);">
                                    <i class="fas fa-check"></i> Baptized
                                </span>
                                <?php if(!empty($member_item['baptism_date'])): ?>
                                    <div style="font-size: 0.7rem; margin-top: 0.25rem;">
                                        <?php echo date('d/m/Y', strtotime($member_item['baptism_date'])); ?>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="badge badge-warning" style="background-color: var(--accent-yellow); color: var(--neutral-900);">
                                    <?php echo ucfirst($member_item['baptism_status'] ?? 'Pending'); ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?php echo $member_item['status'] == 'active' ? 'badge-success' : 'badge-secondary'; ?>" 
                                  style="<?php echo $member_item['status'] == 'active' ? 'background-color: var(--secondary-green);' : 'background-color: var(--neutral-400);'; ?>">
                                <?php echo ucfirst($member_item['status']); ?>
                            </span>
                        </td>
                        <td>
                            <div style="display: flex; gap: 0.5rem;">
                                <a href="members.php?action=view&id=<?php echo $member_item['id']; ?>" class="btn btn-sm btn-info" title="View" style="background-color: var(--secondary-green); border-color: var(--secondary-green);">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="members.php?action=edit&id=<?php echo $member_item['id']; ?>" class="btn btn-sm btn-warning" title="Edit" style="background-color: var(--accent-yellow); border-color: var(--accent-yellow); color: var(--neutral-900);">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <?php if(isAdmin()): ?>
                                <a href="members.php?action=delete&id=<?php echo $member_item['id']; ?>&branch_id=<?php echo urlencode($branch_filter); ?>&status=<?php echo urlencode($status_filter); ?>&search=<?php echo urlencode($search_term); ?>" 
                                   class="btn btn-sm btn-danger" 
                                   title="Delete"
                                   onclick="return confirm('⚠️ Are you sure you want to delete this member?\nThis action cannot be undone.')">
                                    <i class="fas fa-trash"></i>
                                </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if(empty($members)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 3rem;">
                            <i class="fas fa-users" style="font-size: 3rem; color: var(--neutral-300); margin-bottom: 1rem;"></i>
                            <h3 style="color: var(--neutral-500);">No Members Found</h3>
                            <p style="color: var(--neutral-400); margin-bottom: 1rem;">
                                <?php echo $search_term ? 'No results match your search criteria.' : 'Get started by adding your first member.'; ?>
                            </p>
                            <a href="members.php?action=add" class="btn btn-primary" style="background-color: var(--secondary-green); border-color: var(--secondary-green);">
                                <i class="fas fa-user-plus"></i> Add New Member
                            </a>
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
    <h1><i class="fas fa-user-plus" style="color: var(--secondary-green);"></i> <?php echo $action == 'add' ? 'Add New Member' : 'Edit Member'; ?></h1>
    <div>
        <?php if($action == 'edit' && $id > 0): ?>
        <a href="members.php?action=view&id=<?php echo $id; ?>" class="btn btn-info" style="background-color: var(--secondary-green); border-color: var(--secondary-green);">
            <i class="fas fa-eye"></i> View Member
        </a>
        <?php endif; ?>
        <a href="members.php?action=list" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Members
        </a>
    </div>
</div>

<?php if(!empty($error)): ?>
    <div class="alert alert-error">
        <i class="fas fa-exclamation-circle"></i>
        <?php echo htmlspecialchars($error); ?>
    </div>
<?php endif; ?>

<?php if(empty($branches)): ?>
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle"></i>
        No active churches found. Please <a href="<?php echo $base_path; ?>/branches/add.php" style="color: var(--accent-yellow);">add a church</a> first.
    </div>
<?php else: ?>

<form method="POST" action="members.php?action=<?php echo $action; ?><?php echo $id ? '&id=' . $id : ''; ?>">
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-user" style="color: var(--secondary-green);"></i> Personal Information</h3>
            <?php if($action == 'edit'): ?>
            <span class="badge badge-info" style="background-color: var(--accent-yellow); color: var(--neutral-900);">Member #: <?php echo htmlspecialchars($member['member_number']); ?></span>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <div class="form-group">
                <label for="branch_id">
                    <i class="fas fa-church" style="color: var(--accent-yellow);"></i> Church *
                </label>
                <select id="branch_id" name="branch_id" class="form-control" required>
                    <option value="">-- Select Church --</option>
                    <?php 
                    $current_center = '';
                    foreach($branches as $branch): 
                        if($current_center != $branch['center_name']):
                            if($current_center != '') echo '</optgroup>';
                            $current_center = $branch['center_name'];
                            echo '<optgroup label="' . htmlspecialchars($current_center) . '">';
                        endif;
                    ?>
                    <option value="<?php echo $branch['id']; ?>" 
                        <?php 
                        if($action == 'edit') {
                            echo $branch['id'] == ($member['branch_id'] ?? '') ? 'selected' : '';
                        } else {
                            echo (isset($form_data['branch_id']) && $form_data['branch_id'] == $branch['id']) ? 'selected' : '';
                        }
                        ?>>
                        <?php echo htmlspecialchars($branch['branch_name']); ?>
                    </option>
                    <?php endforeach; ?>
                    <?php if($current_center != '') echo '</optgroup>'; ?>
                </select>
            </div>
            
            <div class="form-row">
                <div class="form-group" style="flex: 1;">
                    <label for="member_number">
                        <i class="fas fa-id-card" style="color: var(--accent-yellow);"></i> Member Number *
                    </label>
                    <input type="text" id="member_number" name="member_number" class="form-control" 
                           value="<?php 
                           if($action == 'edit') {
                               echo htmlspecialchars($member['member_number'] ?? '');
                           } else {
                               echo htmlspecialchars($form_data['member_number'] ?? 'MEM' . date('Y') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT));
                           }
                           ?>" 
                           required>
                </div>
                
                <div class="form-group" style="flex: 1;">
                    <label for="first_name">
                        <i class="fas fa-user" style="color: var(--secondary-green);"></i> First Name *
                    </label>
                    <input type="text" id="first_name" name="first_name" class="form-control" 
                           value="<?php 
                           if($action == 'edit') {
                               echo htmlspecialchars($member['first_name'] ?? '');
                           } else {
                               echo htmlspecialchars($form_data['first_name'] ?? '');
                           }
                           ?>" 
                           required>
                </div>
                
                <div class="form-group" style="flex: 1;">
                    <label for="last_name">
                        <i class="fas fa-user" style="color: var(--secondary-green);"></i> Last Name *
                    </label>
                    <input type="text" id="last_name" name="last_name" class="form-control" 
                           value="<?php 
                           if($action == 'edit') {
                               echo htmlspecialchars($member['last_name'] ?? '');
                           } else {
                               echo htmlspecialchars($form_data['last_name'] ?? '');
                           }
                           ?>" 
                           required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group" style="flex: 1;">
                    <label for="middle_name">Middle Name</label>
                    <input type="text" id="middle_name" name="middle_name" class="form-control" 
                           value="<?php 
                           if($action == 'edit') {
                               echo htmlspecialchars($member['middle_name'] ?? '');
                           } else {
                               echo htmlspecialchars($form_data['middle_name'] ?? '');
                           }
                           ?>">
                </div>
                
                <div class="form-group" style="flex: 1;">
                    <label for="date_of_birth">Date of Birth</label>
                    <input type="date" id="date_of_birth" name="date_of_birth" class="form-control"
                           value="<?php 
                           if($action == 'edit') {
                               echo htmlspecialchars($member['date_of_birth'] ?? '');
                           } else {
                               echo htmlspecialchars($form_data['date_of_birth'] ?? '');
                           }
                           ?>">
                </div>
                
                <div class="form-group" style="flex: 1;">
                    <label for="gender">Gender</label>
                    <select id="gender" name="gender" class="form-control">
                        <option value="">Select Gender</option>
                        <option value="Male" <?php 
                           if($action == 'edit') {
                               echo ($member['gender'] ?? '') == 'Male' ? 'selected' : '';
                           } else {
                               echo (isset($form_data['gender']) && $form_data['gender'] == 'Male') ? 'selected' : '';
                           }
                        ?>>Male</option>
                        <option value="Female" <?php 
                           if($action == 'edit') {
                               echo ($member['gender'] ?? '') == 'Female' ? 'selected' : '';
                           } else {
                               echo (isset($form_data['gender']) && $form_data['gender'] == 'Female') ? 'selected' : '';
                           }
                        ?>>Female</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group" style="flex: 1;">
                    <label for="marital_status">Marital Status</label>
                    <select id="marital_status" name="marital_status" class="form-control">
                        <option value="">Select Status</option>
                        <option value="Single" <?php 
                           if($action == 'edit') {
                               echo ($member['marital_status'] ?? '') == 'Single' ? 'selected' : '';
                           } else {
                               echo (isset($form_data['marital_status']) && $form_data['marital_status'] == 'Single') ? 'selected' : '';
                           }
                        ?>>Single</option>
                        <option value="Married" <?php 
                           if($action == 'edit') {
                               echo ($member['marital_status'] ?? '') == 'Married' ? 'selected' : '';
                           } else {
                               echo (isset($form_data['marital_status']) && $form_data['marital_status'] == 'Married') ? 'selected' : '';
                           }
                        ?>>Married</option>
                        <option value="Divorced" <?php 
                           if($action == 'edit') {
                               echo ($member['marital_status'] ?? '') == 'Divorced' ? 'selected' : '';
                           } else {
                               echo (isset($form_data['marital_status']) && $form_data['marital_status'] == 'Divorced') ? 'selected' : '';
                           }
                        ?>>Divorced</option>
                        <option value="Widowed" <?php 
                           if($action == 'edit') {
                               echo ($member['marital_status'] ?? '') == 'Widowed' ? 'selected' : '';
                           } else {
                               echo (isset($form_data['marital_status']) && $form_data['marital_status'] == 'Widowed') ? 'selected' : '';
                           }
                        ?>>Widowed</option>
                    </select>
                </div>
                
                <div class="form-group" style="flex: 1;">
                    <label for="occupation">Occupation</label>
                    <input type="text" id="occupation" name="occupation" class="form-control" 
                           value="<?php 
                           if($action == 'edit') {
                               echo htmlspecialchars($member['occupation'] ?? '');
                           } else {
                               echo htmlspecialchars($form_data['occupation'] ?? '');
                           }
                           ?>">
                </div>
                
                <div class="form-group" style="flex: 1;">
                    <label for="join_date">Join Date</label>
                    <input type="date" id="join_date" name="join_date" class="form-control" 
                           value="<?php 
                           if($action == 'edit') {
                               echo htmlspecialchars($member['join_date'] ?? date('Y-m-d'));
                           } else {
                               echo htmlspecialchars($form_data['join_date'] ?? date('Y-m-d'));
                           }
                           ?>">
                </div>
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
                    <label for="phone">
                        <i class="fas fa-phone" style="color: var(--secondary-green);"></i> Phone
                    </label>
                    <input type="tel" id="phone" name="phone" class="form-control" 
                           placeholder="e.g., +27 11 123 4567"
                           value="<?php 
                           if($action == 'edit') {
                               echo htmlspecialchars($member['phone'] ?? '');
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
                           placeholder="member@example.com"
                           value="<?php 
                           if($action == 'edit') {
                               echo htmlspecialchars($member['email'] ?? '');
                           } else {
                               echo htmlspecialchars($form_data['email'] ?? '');
                           }
                           ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label for="address">
                    <i class="fas fa-map-marker-alt" style="color: var(--accent-yellow);"></i> Address
                </label>
                <textarea id="address" name="address" class="form-control" rows="2" 
                          placeholder="Enter complete address"><?php 
                          if($action == 'edit') {
                              echo htmlspecialchars($member['address'] ?? '');
                          } else {
                              echo htmlspecialchars($form_data['address'] ?? '');
                          }
                          ?></textarea>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-church" style="color: var(--accent-yellow);"></i> Church Information</h3>
        </div>
        <div class="card-body">
            <div class="form-row">
                <div class="form-group" style="flex: 1;">
                    <label for="baptism_status">Baptism Status</label>
                    <select id="baptism_status" name="baptism_status" class="form-control">
                        <option value="pending" <?php 
                           if($action == 'edit') {
                               echo ($member['baptism_status'] ?? '') == 'pending' ? 'selected' : '';
                           } else {
                               echo (isset($form_data['baptism_status']) && $form_data['baptism_status'] == 'pending') ? 'selected' : '';
                           }
                        ?>>Pending</option>
                        <option value="baptized" <?php 
                           if($action == 'edit') {
                               echo ($member['baptism_status'] ?? '') == 'baptized' ? 'selected' : '';
                           } else {
                               echo (isset($form_data['baptism_status']) && $form_data['baptism_status'] == 'baptized') ? 'selected' : '';
                           }
                        ?>>Baptized</option>
                        <option value="not_baptized" <?php 
                           if($action == 'edit') {
                               echo ($member['baptism_status'] ?? '') == 'not_baptized' ? 'selected' : '';
                           } else {
                               echo (isset($form_data['baptism_status']) && $form_data['baptism_status'] == 'not_baptized') ? 'selected' : '';
                           }
                        ?>>Not Baptized</option>
                    </select>
                </div>
                
                <div class="form-group" style="flex: 1;">
                    <label for="baptism_date">Baptism Date</label>
                    <input type="date" id="baptism_date" name="baptism_date" class="form-control"
                           value="<?php 
                           if($action == 'edit') {
                               echo htmlspecialchars($member['baptism_date'] ?? '');
                           } else {
                               echo htmlspecialchars($form_data['baptism_date'] ?? '');
                           }
                           ?>">
                </div>
                
                <div class="form-group" style="flex: 1;">
                    <label for="status">Membership Status</label>
                    <select id="status" name="status" class="form-control">
                        <option value="active" <?php 
                           if($action == 'edit') {
                               echo ($member['status'] ?? '') == 'active' ? 'selected' : '';
                           } else {
                               echo (isset($form_data['status']) && $form_data['status'] == 'active') ? 'selected' : '';
                           }
                        ?>>Active</option>
                        <option value="inactive" <?php 
                           if($action == 'edit') {
                               echo ($member['status'] ?? '') == 'inactive' ? 'selected' : '';
                           } else {
                               echo (isset($form_data['status']) && $form_data['status'] == 'inactive') ? 'selected' : '';
                           }
                        ?>>Inactive</option>
                        <option value="transferred" <?php 
                           if($action == 'edit') {
                               echo ($member['status'] ?? '') == 'transferred' ? 'selected' : '';
                           } else {
                               echo (isset($form_data['status']) && $form_data['status'] == 'transferred') ? 'selected' : '';
                           }
                        ?>>Transferred</option>
                        <option value="deceased" <?php 
                           if($action == 'edit') {
                               echo ($member['status'] ?? '') == 'deceased' ? 'selected' : '';
                           } else {
                               echo (isset($form_data['status']) && $form_data['status'] == 'deceased') ? 'selected' : '';
                           }
                        ?>>Deceased</option>
                    </select>
                </div>
            </div>
        </div>
    </div>
    
    <div style="display: flex; gap: 1rem; margin-top: 1rem;">
        <button type="submit" class="btn btn-primary" style="padding: 1rem 2rem; background-color: var(--secondary-green); border-color: var(--secondary-green);">
            <i class="fas fa-save"></i> <?php echo $action == 'add' ? 'Save Member' : 'Update Member'; ?>
        </button>
        <a href="members.php?action=list" class="btn btn-secondary" style="padding: 1rem 2rem;">
            <i class="fas fa-times"></i> Cancel
        </a>
    </div>
</form>

<?php endif; ?>

<?php elseif($action == 'view' && $id > 0 && $view_member): ?>
<!-- VIEW SINGLE MEMBER -->
<div class="page-header">
    <h1>
        <i class="fas fa-user-circle" style="color: var(--secondary-green);"></i>
        Member Profile
    </h1>
    <div style="display: flex; gap: 0.5rem;">
        <a href="members.php?action=edit&id=<?php echo $view_member['id']; ?>" class="btn btn-warning" style="background-color: var(--accent-yellow); border-color: var(--accent-yellow); color: var(--neutral-900);">
            <i class="fas fa-edit"></i> Edit Member
        </a>
        <a href="members.php?action=list<?php echo isset($view_member['branch_id']) ? '&branch_id=' . $view_member['branch_id'] : ''; ?>" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Members
        </a>
    </div>
</div>

<!-- Member Profile Header -->
<div style="background: linear-gradient(135deg, var(--secondary-green), #0f766e); border-radius: var(--radius-xl); padding: 2.5rem; margin-bottom: 2rem; color: white;">
    <div style="display: flex; gap: 2rem; align-items: center; flex-wrap: wrap;">
        <!-- Avatar -->
        <div style="width: 120px; height: 120px; background: linear-gradient(135deg, var(--accent-yellow), #e6b800); border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 4px solid rgba(255,255,255,0.2);">
            <span style="font-size: 3rem; font-weight: 700; color: var(--neutral-900);">
                <?php echo strtoupper(substr($view_member['first_name'], 0, 1) . substr($view_member['last_name'], 0, 1)); ?>
            </span>
        </div>
        
        <!-- Member Info -->
        <div style="flex: 1;">
            <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 0.5rem; flex-wrap: wrap;">
                <h1 style="font-size: 2.5rem; margin: 0;"><?php echo htmlspecialchars($view_member['first_name'] . ' ' . $view_member['last_name']); ?></h1>
                <span class="badge" style="background: var(--accent-yellow); color: var(--neutral-900); font-weight: 600;">
                    <?php echo ucfirst($view_member['status'] ?? 'active'); ?>
                </span>
            </div>
            
            <div style="display: flex; gap: 2rem; margin-bottom: 1rem; flex-wrap: wrap;">
                <div>
                    <div style="color: rgba(255,255,255,0.8); font-size: 0.875rem;">Member Number</div>
                    <div style="font-size: 1.25rem; font-weight: 600;"><?php echo htmlspecialchars($view_member['member_number']); ?></div>
                </div>
                <?php if(!empty($view_member['middle_name'])): ?>
                <div>
                    <div style="color: rgba(255,255,255,0.8); font-size: 0.875rem;">Middle Name</div>
                    <div style="font-size: 1.25rem; font-weight: 600;"><?php echo htmlspecialchars($view_member['middle_name']); ?></div>
                </div>
                <?php endif; ?>
                <?php if($age): ?>
                <div>
                    <div style="color: rgba(255,255,255,0.8); font-size: 0.875rem;">Age</div>
                    <div style="font-size: 1.25rem; font-weight: 600;"><?php echo $age; ?> years</div>
                </div>
                <?php endif; ?>
            </div>
            
            <div style="display: flex; gap: 1.5rem; color: rgba(255,255,255,0.9); flex-wrap: wrap;">
                <span><i class="fas fa-church"></i> <?php echo htmlspecialchars($view_member['branch_name'] ?? 'N/A'); ?></span>
                <span><i class="fas fa-building"></i> <?php echo htmlspecialchars($view_member['center_name'] ?? 'N/A'); ?></span>
                <span><i class="fas fa-calendar-alt"></i> Joined: <?php echo date('d M Y', strtotime($view_member['join_date'])); ?></span>
            </div>
        </div>
    </div>
</div>

<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem;">
    <!-- Left Column - Personal Details -->
    <div>
        <!-- Personal Information Card -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-user" style="color: var(--secondary-green);"></i> Personal Information</h3>
            </div>
            <div class="card-body">
                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 1.5rem;">
                    <div>
                        <div style="color: var(--neutral-500); font-size: 0.875rem; margin-bottom: 0.25rem;">Full Name</div>
                        <div style="font-weight: 600; font-size: 1.1rem;">
                            <?php echo htmlspecialchars($view_member['first_name'] . ' ' . (!empty($view_member['middle_name']) ? $view_member['middle_name'] . ' ' : '') . $view_member['last_name']); ?>
                        </div>
                    </div>
                    
                    <div>
                        <div style="color: var(--neutral-500); font-size: 0.875rem; margin-bottom: 0.25rem;">Date of Birth</div>
                        <div style="font-weight: 600;">
                            <?php echo $view_member['date_of_birth'] ? date('F d, Y', strtotime($view_member['date_of_birth'])) : 'N/A'; ?>
                            <?php if($age): ?> (<?php echo $age; ?> years)<?php endif; ?>
                        </div>
                    </div>
                    
                    <div>
                        <div style="color: var(--neutral-500); font-size: 0.875rem; margin-bottom: 0.25rem;">Gender</div>
                        <div style="font-weight: 600;">
                            <?php if($view_member['gender'] == 'Male'): ?>
                                <span style="display: flex; align-items: center; gap: 0.5rem;">
                                    <span style="display: inline-block; width: 10px; height: 10px; background: var(--secondary-green); border-radius: 50%;"></span>
                                    <?php echo htmlspecialchars($view_member['gender'] ?? 'N/A'); ?>
                                </span>
                            <?php elseif($view_member['gender'] == 'Female'): ?>
                                <span style="display: flex; align-items: center; gap: 0.5rem;">
                                    <span style="display: inline-block; width: 10px; height: 10px; background: var(--accent-yellow); border-radius: 50%;"></span>
                                    <?php echo htmlspecialchars($view_member['gender'] ?? 'N/A'); ?>
                                </span>
                            <?php else: ?>
                                N/A
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div>
                        <div style="color: var(--neutral-500); font-size: 0.875rem; margin-bottom: 0.25rem;">Marital Status</div>
                        <div style="font-weight: 600;"><?php echo htmlspecialchars($view_member['marital_status'] ?? 'N/A'); ?></div>
                    </div>
                    
                    <div>
                        <div style="color: var(--neutral-500); font-size: 0.875rem; margin-bottom: 0.25rem;">Occupation</div>
                        <div style="font-weight: 600;"><?php echo htmlspecialchars($view_member['occupation'] ?? 'N/A'); ?></div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Contact Information Card -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-address-book" style="color: var(--accent-yellow);"></i> Contact Information</h3>
            </div>
            <div class="card-body">
                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 1.5rem;">
                    <div>
                        <div style="color: var(--neutral-500); font-size: 0.875rem; margin-bottom: 0.25rem;">
                            <i class="fas fa-phone" style="color: var(--secondary-green);"></i> Phone
                        </div>
                        <div style="font-weight: 600;">
                            <?php if(!empty($view_member['phone'])): ?>
                                <a href="tel:<?php echo htmlspecialchars($view_member['phone']); ?>" style="color: var(--neutral-800); text-decoration: none;">
                                    <?php echo htmlspecialchars($view_member['phone']); ?>
                                </a>
                            <?php else: ?>
                                <span style="color: var(--neutral-400);">Not provided</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div>
                        <div style="color: var(--neutral-500); font-size: 0.875rem; margin-bottom: 0.25rem;">
                            <i class="fas fa-envelope" style="color: var(--accent-yellow);"></i> Email
                        </div>
                        <div style="font-weight: 600;">
                            <?php if(!empty($view_member['email'])): ?>
                                <a href="mailto:<?php echo htmlspecialchars($view_member['email']); ?>" style="color: var(--neutral-800); text-decoration: none;">
                                    <?php echo htmlspecialchars($view_member['email']); ?>
                                </a>
                            <?php else: ?>
                                <span style="color: var(--neutral-400);">Not provided</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div style="margin-top: 1.5rem;">
                    <div style="color: var(--neutral-500); font-size: 0.875rem; margin-bottom: 0.25rem;">
                        <i class="fas fa-map-marker-alt" style="color: var(--accent-yellow);"></i> Address
                    </div>
                    <div style="font-weight: 600;">
                        <?php if(!empty($view_member['address'])): ?>
                            <?php echo nl2br(htmlspecialchars($view_member['address'])); ?>
                        <?php else: ?>
                            <span style="color: var(--neutral-400);">Not provided</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Church Information Card -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-church" style="color: var(--accent-yellow);"></i> Church Information</h3>
            </div>
            <div class="card-body">
                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 1.5rem;">
                    <div>
                        <div style="color: var(--neutral-500); font-size: 0.875rem; margin-bottom: 0.25rem;">Center</div>
                        <div style="font-weight: 600;">
                            <a href="<?php echo $base_path; ?>/centers/view.php?id=<?php echo $view_member['center_id']; ?>" style="color: var(--secondary-green); text-decoration: none;">
                                <?php echo htmlspecialchars($view_member['center_name']); ?>
                            </a>
                            <?php if(!empty($view_member['center_code'])): ?>
                                <span style="color: var(--neutral-500); font-size: 0.875rem;">(<?php echo htmlspecialchars($view_member['center_code']); ?>)</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div>
                        <div style="color: var(--neutral-500); font-size: 0.875rem; margin-bottom: 0.25rem;">Church</div>
                        <div style="font-weight: 600;">
                            <a href="<?php echo $base_path; ?>/branches/view.php?id=<?php echo $view_member['branch_id']; ?>" style="color: var(--accent-yellow); text-decoration: none;">
                                <?php echo htmlspecialchars($view_member['branch_name']); ?>
                            </a>
                            <?php if(!empty($view_member['branch_code'])): ?>
                                <span style="color: var(--neutral-500); font-size: 0.875rem;">(<?php echo htmlspecialchars($view_member['branch_code']); ?>)</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div>
                        <div style="color: var(--neutral-500); font-size: 0.875rem; margin-bottom: 0.25rem;">Church Pastor</div>
                        <div style="font-weight: 600;">
                            <?php echo htmlspecialchars($view_member['church_pastor'] ?? 'N/A'); ?>
                        </div>
                    </div>
                    
                    <div>
                        <div style="color: var(--neutral-500); font-size: 0.875rem; margin-bottom: 0.25rem;">Join Date</div>
                        <div style="font-weight: 600;">
                            <?php echo date('F d, Y', strtotime($view_member['join_date'])); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Right Column - Baptism & Timeline -->
    <div>
        <!-- Baptism Information Card -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-water" style="color: var(--secondary-green);"></i> Baptism Information</h3>
            </div>
            <div class="card-body">
                <div style="text-align: center; margin-bottom: 1.5rem;">
                    <?php if(($view_member['baptism_status'] ?? '') == 'baptized'): ?>
                        <div style="width: 80px; height: 80px; background: linear-gradient(135deg, var(--secondary-green), #0f766e); border-radius: 50%; margin: 0 auto 1rem; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-check" style="font-size: 2.5rem; color: white;"></i>
                        </div>
                        <h3 style="color: var(--secondary-green); margin-bottom: 0.5rem;">Baptized</h3>
                        <?php if(!empty($view_member['baptism_date'])): ?>
                            <p style="color: var(--neutral-600);">
                                <i class="fas fa-calendar"></i> <?php echo date('F d, Y', strtotime($view_member['baptism_date'])); ?>
                            </p>
                        <?php endif; ?>
                    <?php else: ?>
                        <div style="width: 80px; height: 80px; background: var(--neutral-200); border-radius: 50%; margin: 0 auto 1rem; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-clock" style="font-size: 2.5rem; color: var(--neutral-500);"></i>
                        </div>
                        <h3 style="color: var(--neutral-600); margin-bottom: 0.5rem;"><?php echo ucfirst($view_member['baptism_status'] ?? 'Pending'); ?></h3>
                        <p style="color: var(--neutral-500);">Not yet baptized</p>
                    <?php endif; ?>
                </div>
                
                <?php if(($view_member['baptism_status'] ?? '') != 'baptized'): ?>
                <div style="text-align: center; margin-top: 1rem;">
                    <a href="members.php?action=edit&id=<?php echo $view_member['id']; ?>" class="btn btn-primary btn-sm" style="background-color: var(--secondary-green); border-color: var(--secondary-green);">
                        <i class="fas fa-check-circle"></i> Record Baptism
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Membership Timeline Card -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-history" style="color: var(--accent-yellow);"></i> Membership Timeline</h3>
            </div>
            <div class="card-body">
                <div style="position: relative; padding-left: 2rem;">
                    <?php foreach($timeline as $event): ?>
                    <div style="position: relative; padding-bottom: 1.5rem; border-left: 2px solid var(--neutral-300); padding-left: 1.5rem; margin-left: 0.5rem;">
                        <div style="position: absolute; left: -0.5rem; top: 0; width: 1rem; height: 1rem; background: <?php echo $event['event'] == 'Joined' ? 'var(--secondary-green)' : 'var(--accent-yellow)'; ?>; border-radius: 50%; border: 2px solid white;"></div>
                        <div style="font-weight: 600; margin-bottom: 0.25rem;"><?php echo htmlspecialchars($event['event']); ?></div>
                        <div style="color: var(--neutral-500); font-size: 0.875rem;">
                            <i class="fas fa-calendar"></i> <?php echo date('F d, Y', strtotime($event['event_date'])); ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    
                    <?php if(empty($timeline)): ?>
                    <div style="text-align: center; padding: 2rem; color: var(--neutral-500);">
                        <i class="fas fa-history"></i> No timeline events available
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
                    <a href="members.php?action=edit&id=<?php echo $view_member['id']; ?>" class="btn btn-warning" style="display: flex; align-items: center; justify-content: center; gap: 0.5rem; background-color: var(--accent-yellow); border-color: var(--accent-yellow); color: var(--neutral-900);">
                        <i class="fas fa-edit"></i> Edit Member Information
                    </a>
                    <a href="<?php echo $base_path; ?>/reports/index.php?type=members&member_id=<?php echo $view_member['id']; ?>" class="btn btn-info" style="display: flex; align-items: center; justify-content: center; gap: 0.5rem; background-color: var(--secondary-green); border-color: var(--secondary-green);">
                        <i class="fas fa-chart-line"></i> View Reports
                    </a>
                    <?php if(isAdmin()): ?>
                    <a href="members.php?action=delete&id=<?php echo $view_member['id']; ?>" 
                       class="btn btn-danger" 
                       style="display: flex; align-items: center; justify-content: center; gap: 0.5rem;"
                       onclick="return confirm('⚠️ Are you sure you want to delete this member?\nThis action cannot be undone.')">
                        <i class="fas fa-trash"></i> Delete Member
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php else: ?>
<!-- Default redirect to list -->
<?php header("Location: members.php?action=list"); exit(); ?>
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