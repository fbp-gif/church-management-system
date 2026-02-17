<?php
// modules/dashboard.php
require_once '../includes/auth.php'; 
require_once '../config/database.php'; 

requireAuth();

$database = new Database();
$db = $database->getConnection();

// Get statistics based on user role
$stats = [];

try {
    if(isAdmin()) {
        // Admin sees all statistics
        $queries = [
            'total_centers' => "SELECT COUNT(*) as count FROM centers",
            'total_churches' => "SELECT COUNT(*) as count FROM branches",
            'total_members' => "SELECT COUNT(*) as count FROM members",
            'total_users' => "SELECT COUNT(*) as count FROM users",
            'active_members' => "SELECT COUNT(*) as count FROM members WHERE status = 'active'",
            'baptized_members' => "SELECT COUNT(*) as count FROM members WHERE baptism_status = 'baptized'",
            'new_members_month' => "SELECT COUNT(*) as count FROM members WHERE MONTH(join_date) = MONTH(CURDATE()) AND YEAR(join_date) = YEAR(CURDATE())"
        ];
        
        foreach($queries as $key => $query) {
            try {
                $stmt = $db->query($query);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                $stats[$key] = $result['count'] ?? 0;
            } catch(PDOException $e) {
                $stats[$key] = 0;
            }
        }
        
        // Get recent activities
        try {
            $recent_activities_query = "SELECT a.*, u.full_name FROM activity_logs a JOIN users u ON a.user_id = u.id ORDER BY a.created_at DESC LIMIT 10";
            $recent_activities = $db->query($recent_activities_query)->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            $recent_activities = [];
        }
        
    } elseif(isDistrictManager()) {
        // District manager sees all data
        $stats['total_centers'] = $db->query("SELECT COUNT(*) FROM centers")->fetchColumn();
        $stats['total_churches'] = $db->query("SELECT COUNT(*) FROM branches")->fetchColumn();
        $stats['total_members'] = $db->query("SELECT COUNT(*) FROM members")->fetchColumn();
        $stats['active_members'] = $db->query("SELECT COUNT(*) FROM members WHERE status = 'active'")->fetchColumn();
        
    } elseif(isCenterManager()) {
        // Center manager sees their center data
        $center_id = getCurrentUserCenter($db);
        if($center_id) {
            $stmt = $db->prepare("SELECT COUNT(*) FROM branches WHERE center_id = ?");
            $stmt->execute([$center_id]);
            $stats['total_churches'] = $stmt->fetchColumn();
            
            $stmt = $db->prepare("SELECT COUNT(*) FROM members m JOIN branches b ON m.branch_id = b.id WHERE b.center_id = ?");
            $stmt->execute([$center_id]);
            $stats['total_members'] = $stmt->fetchColumn();
            
            $stmt = $db->prepare("SELECT COUNT(*) FROM members m JOIN branches b ON m.branch_id = b.id WHERE b.center_id = ? AND m.status = 'active'");
            $stmt->execute([$center_id]);
            $stats['active_members'] = $stmt->fetchColumn();
        } else {
            $stats['total_churches'] = 0;
            $stats['total_members'] = 0;
            $stats['active_members'] = 0;
        }
        
    } elseif(isChurchAdmin()) {
        // Church admin sees their church data
        $branch_id = getCurrentUserBranch($db);
        if($branch_id) {
            $stmt = $db->prepare("SELECT COUNT(*) FROM members WHERE branch_id = ?");
            $stmt->execute([$branch_id]);
            $stats['total_members'] = $stmt->fetchColumn();
            
            $stmt = $db->prepare("SELECT COUNT(*) FROM members WHERE branch_id = ? AND status = 'active'");
            $stmt->execute([$branch_id]);
            $stats['active_members'] = $stmt->fetchColumn();
            
            $stmt = $db->prepare("SELECT COUNT(*) FROM members WHERE branch_id = ? AND baptism_status = 'baptized'");
            $stmt->execute([$branch_id]);
            $stats['baptized_members'] = $stmt->fetchColumn();
        } else {
            $stats['total_members'] = 0;
            $stats['active_members'] = 0;
            $stats['baptized_members'] = 0;
        }
    }
    
    // Get recent members
    try {
        $recent_members_query = "SELECT m.*, b.branch_name FROM members m 
                                LEFT JOIN branches b ON m.branch_id = b.id 
                                ORDER BY m.created_at DESC LIMIT 10";
        $recent_members = $db->query($recent_members_query)->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        $recent_members = [];
    }
    
    // Get upcoming birthdays (next 30 days)
    try {
        $birthdays_query = "SELECT m.*, b.branch_name, 
                            DATE_FORMAT(m.date_of_birth, '%m-%d') as birthday 
                            FROM members m 
                            LEFT JOIN branches b ON m.branch_id = b.id 
                            WHERE m.date_of_birth IS NOT NULL 
                            AND DATE_ADD(
                                DATE(m.date_of_birth), 
                                INTERVAL YEAR(CURDATE()) - YEAR(m.date_of_birth) + 
                                IF(DAYOFYEAR(m.date_of_birth) < DAYOFYEAR(CURDATE()), 1, 0) YEAR
                            ) BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                            ORDER BY birthday LIMIT 10";
        $upcoming_birthdays = $db->query($birthdays_query)->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        error_log("Birthday query error: " . $e->getMessage());
        $upcoming_birthdays = [];
    }
    
} catch(PDOException $e) {
    error_log("Dashboard error: " . $e->getMessage());
    $stats = [];
    $recent_members = [];
    $upcoming_birthdays = [];
    $recent_activities = [];
}

// Helper function for center manager
function getCurrentUserCenter($db) {
    try {
        $query = "SELECT center_id FROM user_centers WHERE user_id = :user_id LIMIT 1";
        $stmt = $db->prepare($query);
        $stmt->execute([':user_id' => $_SESSION['user_id']]);
        return $stmt->fetchColumn() ?: 0;
    } catch(PDOException $e) {
        return 0;
    }
}

function getCurrentUserBranch($db) {
    try {
        $query = "SELECT branch_id FROM user_branches WHERE user_id = :user_id LIMIT 1";
        $stmt = $db->prepare($query);
        $stmt->execute([':user_id' => $_SESSION['user_id']]);
        return $stmt->fetchColumn() ?: 0;
    } catch(PDOException $e) {
        return 0;
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<!-- Welcome Banner -->
<div style="background: linear-gradient(135deg, var(--primary-green), var(--primary-green-dark)); border-radius: var(--radius-xl); padding: 2rem; margin-bottom: 2rem; color: white; display: flex; justify-content: space-between; align-items: center;">
    <div>
        <h1 style="font-size: 2rem; margin-bottom: 0.5rem;">
            Welcome back, <?php echo htmlspecialchars(getCurrentUserName()); ?>!
        </h1>
        <p style="opacity: 0.9; font-size: 1.1rem;">
            <?php echo date('l, F j, Y'); ?>
        </p>
    </div>
    <div style="background: rgba(255,255,255,0.2); padding: 1rem 2rem; border-radius: var(--radius-lg);">
        <i class="fas fa-user-shield" style="margin-right: 0.5rem;"></i>
        <?php echo ucfirst(str_replace('_', ' ', getCurrentUserRole())); ?>
    </div>
</div>

<?php if(isset($_GET['welcome'])): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i>
        Welcome back! You have successfully logged in.
    </div>
<?php endif; ?>

<!-- Statistics Cards -->
<div class="stats-grid">
    <?php if(isAdmin() || isDistrictManager()): ?>
        <div class="stat-card">
            <div class="stat-icon green">
                <i class="fas fa-building"></i>
            </div>
            <div class="stat-details">
                <h3>Total Centers</h3>
                <p class="stat-number"><?php echo number_format($stats['total_centers'] ?? 0); ?></p>
                <a href="../modules/centers/centers.php" style="color: var(--primary-green); font-size: 0.875rem; text-decoration: none;">
                    View all <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
    <?php endif; ?>
    
    <div class="stat-card">
        <div class="stat-icon yellow">
            <i class="fas fa-church"></i>
        </div>
        <div class="stat-details">
            <h3>Total Churches</h3>
            <p class="stat-number"><?php echo number_format($stats['total_churches'] ?? 0); ?></p>
            <a href="../modules/branches/index.php" style="color: var(--accent-yellow); font-size: 0.875rem; text-decoration: none;">
                View all <i class="fas fa-arrow-right"></i>
            </a>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon green">
            <i class="fas fa-users"></i>
        </div>
        <div class="stat-details">
            <h3>Total Members</h3>
            <p class="stat-number"><?php echo number_format($stats['total_members'] ?? 0); ?></p>
            <a href="../modules/members/index.php" style="color: var(--primary-green); font-size: 0.875rem; text-decoration: none;">
                View all <i class="fas fa-arrow-right"></i>
            </a>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon blue">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="stat-details">
            <h3>Active Members</h3>
            <p class="stat-number"><?php echo number_format($stats['active_members'] ?? 0); ?></p>
            <span style="color: var(--neutral-500); font-size: 0.875rem;">
                <?php echo ($stats['total_members'] ?? 0) > 0 ? round(($stats['active_members'] ?? 0) / ($stats['total_members'] ?? 1) * 100, 1) : 0; ?>% of total
            </span>
        </div>
    </div>
    
    <?php if(isAdmin()): ?>
        <div class="stat-card">
            <div class="stat-icon green">
                <i class="fas fa-water"></i>
            </div>
            <div class="stat-details">
                <h3>Baptized</h3>
                <p class="stat-number"><?php echo number_format($stats['baptized_members'] ?? 0); ?></p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon yellow">
                <i class="fas fa-user-plus"></i>
            </div>
            <div class="stat-details">
                <h3>New This Month</h3>
                <p class="stat-number"><?php echo number_format($stats['new_members_month'] ?? 0); ?></p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon blue">
                <i class="fas fa-users-cog"></i>
            </div>
            <div class="stat-details">
                <h3>System Users</h3>
                <p class="stat-number"><?php echo number_format($stats['total_users'] ?? 0); ?></p>
                <a href="../modules/settings/index.php?tab=users" style="color: var(--secondary-blue); font-size: 0.875rem; text-decoration: none;">
                    Manage <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Quick Actions -->
<div style="display: flex; gap: 1rem; margin-bottom: 2rem; flex-wrap: wrap;">
    <a href="../modules/members/add.php" class="btn btn-success">
        <i class="fas fa-user-plus"></i> Add New Member
    </a>
    <a href="../modules/branches/add.php" class="btn btn-warning">
        <i class="fas fa-plus-circle"></i> Add New Church
    </a>
    <a href="../modules/centers/centers.php?action=add" class="btn btn-warning">
        <i class="fas fa-plus-circle"></i> Add New Center
    </a>
    <a href="../modules/import/upload.php" class="btn btn-info">
        <i class="fas fa-upload"></i> Import Data
    </a>
    <a href="../modules/export/export.php" class="btn btn-secondary">
        <i class="fas fa-download"></i> Export Data
    </a>
</div>

<!-- Dashboard Grid -->
<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem;">
    <!-- Left Column -->
    <div>
        <!-- Recent Members -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-user-friends" style="color: var(--primary-green);"></i> Recent Members</h3>
                <a href="../modules/members/index.php" class="btn btn-success btn-sm">
                    View All <i class="fas fa-arrow-right"></i>
                </a>
            </div>
            <div class="card-body">
                <?php if(!empty($recent_members)): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Member #</th>
                                    <th>Name</th>
                                    <th>Church</th>
                                    <th>Joined</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($recent_members as $member): ?>
                                <tr>
                                    <td>
                                        <span style="font-family: monospace; font-weight: 600; color: var(--primary-green);">
                                            <?php echo htmlspecialchars($member['member_number'] ?? ''); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="font-weight: 600;">
                                            <?php echo htmlspecialchars(($member['first_name'] ?? '') . ' ' . ($member['last_name'] ?? '')); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span style="font-size: 0.875rem; color: var(--neutral-600);">
                                            <i class="fas fa-church"></i> 
                                            <?php echo htmlspecialchars($member['branch_name'] ?? ''); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span style="font-size: 0.875rem;">
                                            <?php echo isset($member['join_date']) ? date('d M Y', strtotime($member['join_date'])) : ''; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="../modules/members/view.php?id=<?php echo $member['id'] ?? 0; ?>" class="btn btn-sm btn-info">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div style="text-align: center; padding: 2rem;">
                        <i class="fas fa-users" style="font-size: 3rem; color: var(--neutral-300); margin-bottom: 1rem;"></i>
                        <h3 style="color: var(--neutral-500);">No Members Yet</h3>
                        <p style="color: var(--neutral-400); margin-bottom: 1rem;">Start by adding your first member.</p>
                        <a href="../modules/members/add.php" class="btn btn-success">
                            <i class="fas fa-user-plus"></i> Add Member
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Church Growth Chart Placeholder -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-chart-line" style="color: var(--accent-yellow);"></i> Church Growth</h3>
                <span class="badge badge-warning">Last 6 months</span>
            </div>
            <div class="card-body">
                <div style="height: 200px; display: flex; align-items: center; justify-content: center; background: var(--neutral-100); border-radius: var(--radius-lg);">
                    <div style="text-align: center; color: var(--neutral-500);">
                        <i class="fas fa-chart-bar" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.5;"></i>
                        <p>Chart visualization will appear here</p>
                        <p style="font-size: 0.875rem;">Install a charting library for interactive charts</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Right Column -->
    <div>
        <!-- Upcoming Birthdays -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-birthday-cake" style="color: var(--accent-yellow);"></i> Upcoming Birthdays</h3>
            </div>
            <div class="card-body">
                <?php if(!empty($upcoming_birthdays)): ?>
                    <?php foreach($upcoming_birthdays as $birthday): ?>
                        <div style="display: flex; align-items: center; gap: 1rem; padding: 0.75rem; border-bottom: 1px solid var(--neutral-200);">
                            <div style="width: 40px; height: 40px; background: linear-gradient(135deg, var(--accent-yellow-light), var(--accent-yellow-dark)); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;">
                                <?php echo isset($birthday['date_of_birth']) ? date('d', strtotime($birthday['date_of_birth'])) : '??'; ?>
                            </div>
                            <div style="flex: 1;">
                                <div style="font-weight: 600;">
                                    <?php echo htmlspecialchars(($birthday['first_name'] ?? '') . ' ' . ($birthday['last_name'] ?? '')); ?>
                                </div>
                                <div style="font-size: 0.75rem; color: var(--neutral-500);">
                                    <i class="fas fa-church"></i> <?php echo htmlspecialchars($birthday['branch_name'] ?? ''); ?>
                                </div>
                            </div>
                            <div style="font-size: 0.875rem; color: var(--neutral-600);">
                                <?php 
                                    if(isset($birthday['date_of_birth'])) {
                                        $birthdate = new DateTime($birthday['date_of_birth']);
                                        $today = new DateTime();
                                        $next_birthday = new DateTime(date('Y') . '-' . $birthdate->format('m-d'));
                                        if($next_birthday < $today) {
                                            $next_birthday->modify('+1 year');
                                        }
                                        $days_until = $today->diff($next_birthday)->days;
                                        echo $days_until . ' days';
                                    } else {
                                        echo 'N/A';
                                    }
                                ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="text-align: center; padding: 2rem;">
                        <i class="fas fa-birthday-cake" style="font-size: 3rem; color: var(--neutral-300); margin-bottom: 1rem;"></i>
                        <p style="color: var(--neutral-500);">No upcoming birthdays</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Quick Stats -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-tachometer-alt" style="color: var(--primary-green);"></i> System Overview</h3>
            </div>
            <div class="card-body">
                <div style="display: flex; flex-direction: column; gap: 1rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span style="color: var(--neutral-600);">System Version</span>
                        <span class="badge badge-info">v2.0.0</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span style="color: var(--neutral-600);">Last Login</span>
                        <span style="font-weight: 600;">
                            <?php 
                                try {
                                    $stmt = $db->prepare("SELECT last_login FROM users WHERE id = ?");
                                    $stmt->execute([$_SESSION['user_id']]);
                                    $last_login = $stmt->fetchColumn();
                                    echo $last_login ? date('d M Y H:i', strtotime($last_login)) : 'First login';
                                } catch(PDOException $e) {
                                    echo 'First login';
                                }
                            ?>
                        </span>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span style="color: var(--neutral-600);">Your Role</span>
                        <span class="badge <?php 
                            echo isAdmin() ? 'badge-success' : (isDistrictManager() ? 'badge-warning' : (isCenterManager() ? 'badge-info' : 'badge-secondary')); 
                        ?>">
                            <?php echo ucfirst(str_replace('_', ' ', getCurrentUserRole())); ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Recent Activity (Admin only) -->
        <?php if(isAdmin() && !empty($recent_activities)): ?>
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-history" style="color: var(--accent-yellow);"></i> Recent Activity</h3>
            </div>
            <div class="card-body">
                <?php foreach($recent_activities as $activity): ?>
                    <div style="padding: 0.75rem; border-bottom: 1px solid var(--neutral-200);">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 0.25rem;">
                            <span style="font-weight: 600;"><?php echo htmlspecialchars($activity['full_name'] ?? ''); ?></span>
                            <span style="font-size: 0.75rem; color: var(--neutral-500);">
                                <?php echo isset($activity['created_at']) ? date('H:i', strtotime($activity['created_at'])) : ''; ?>
                            </span>
                        </div>
                        <div style="font-size: 0.875rem; color: var(--neutral-600);">
                            <?php echo htmlspecialchars(($activity['action'] ?? '') . ' ' . ($activity['entity_type'] ?? '')); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>