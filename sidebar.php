<?php
// includes/sidebar.php

require_once dirname(__DIR__) . '/includes/auth.php';

$current_page = basename($_SERVER['PHP_SELF']);
$current_module = basename(dirname($_SERVER['SCRIPT_NAME']));

$user_initial = strtoupper(substr($_SESSION['full_name'] ?? 'U', 0, 1));
$user_name = $_SESSION['full_name'] ?? 'User';
$user_role = $_SESSION['role'] ?? 'user';
$user_email = $_SESSION['email'] ?? '';

$script_name = $_SERVER['SCRIPT_NAME'];
$web_base_path = str_replace('/includes/sidebar.php', '', $script_name);
$web_base_path = rtrim($web_base_path, '/');

if (empty($web_base_path) || $web_base_path == $script_name) {
    $path_parts = explode('/', trim($_SERVER['REQUEST_URI'], '/'));
    if (in_array('modules', $path_parts)) {
        $modules_index = array_search('modules', $path_parts);
        $web_base_path = '/' . implode('/', array_slice($path_parts, 0, $modules_index));
    } else {
        $web_base_path = '';
    }
}

if (empty($web_base_path)) {
    $web_base_path = '/district-management-system';
}

$web_base_path = rtrim($web_base_path, '/');
?>
<div class="sidebar">
    <div class="sidebar-header">
        <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 0.5rem;">
            <div style="width: 40px; height: 40px; background: linear-gradient(135deg, var(--secondary-green), var(--secondary-green-dark)); border-radius: var(--radius-lg); display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-church" style="color: #fef9c3; font-size: 1.25rem;"></i>
            </div>
            <div>
                <h2 style="font-size: 1.25rem; margin: 0; color: white;">DCMS</h2>
                <p style="color: #bbf7d0; font-size: 0.75rem; margin: 0;">District Management</p>
            </div>
        </div>
    </div>
    
    <div style="padding: 1rem 1.5rem; border-bottom: 1px solid rgba(255,255,255,0.1); margin-bottom: 1rem; background: rgba(251, 191, 36, 0.1);">
        <div style="display: flex; align-items: center; gap: 0.75rem;">
            <div style="width: 48px; height: 48px; background: linear-gradient(135deg, var(--accent-yellow), #e6b800); border-radius: var(--radius-lg); display: flex; align-items: center; justify-content: center; color: #064e3b; font-weight: bold; font-size: 1.25rem;">
                <?php echo $user_initial; ?>
            </div>
            <div>
                <div style="font-weight: 600; color: #fef9c3;"><?php echo htmlspecialchars($user_name); ?></div>
                <div style="font-size: 0.75rem; color: #bbf7d0;"><?php echo ucfirst(str_replace('_', ' ', $user_role)); ?></div>
                <?php if($user_email): ?>
                    <div style="font-size: 0.7rem; color: #fde047;"><?php echo htmlspecialchars($user_email); ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="nav">
        <div style="padding: 0 1rem; margin-bottom: 0.5rem; color: #bbf7d0; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 1px;">
            Main Menu
        </div>
        
        <a href="<?php echo $web_base_path; ?>/modules/dashboard.php" class="nav-item <?php echo $current_module == 'dashboard' ? 'active' : ''; ?>">
            <i class="fas fa-chart-pie"></i>
            <span>Dashboard</span>
            <?php if($current_module == 'dashboard'): ?>
                <span style="margin-left: auto; font-size: 0.7rem;">●</span>
            <?php endif; ?>
        </a>
        
        <a href="<?php echo $web_base_path; ?>/modules/centers/centers.php" class="nav-item <?php echo $current_module == 'centers' ? 'active' : ''; ?>">
            <i class="fas fa-building"></i>
            <span>Centers</span>
        </a>
        
        <a href="<?php echo $web_base_path; ?>/modules/branches/branches.php" class="nav-item <?php echo $current_module == 'branches' ? 'active' : ''; ?>">
            <i class="fas fa-church"></i>
            <span>Churches</span>
        </a>
        
        <a href="<?php echo $web_base_path; ?>/modules/members/members.php" class="nav-item <?php echo $current_module == 'members' ? 'active' : ''; ?>">
            <i class="fas fa-users"></i>
            <span>Members</span>
        </a>
        
        <div style="padding: 1rem 1rem 0.5rem; margin-top: 0.5rem; border-top: 1px solid rgba(255,255,255,0.1); color: #bbf7d0; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 1px;">
            Reports & Data
        </div>
        
        <a href="<?php echo $web_base_path; ?>/modules/import/district-stats.php" class="nav-item <?php echo $current_page == 'district-stats.php' ? 'active' : ''; ?>">
            <i class="fas fa-chart-bar"></i>
            <span>District Stats</span>
        </a>
        
        <a href="<?php echo $web_base_path; ?>/modules/import/church_system.php" class="nav-item <?php echo $current_page == 'church_system.php' ? 'active' : ''; ?>">
            <i class="fas fa-database"></i>
            <span>Church System</span>
        </a>
        
        <a href="<?php echo $web_base_path; ?>/modules/reports/index.php" class="nav-item <?php echo $current_module == 'reports' && $current_page != 'district-stats.php' ? 'active' : ''; ?>">
            <i class="fas fa-file-alt"></i>
            <span>Reports</span>
        </a>
        
        <a href="<?php echo $web_base_path; ?>/modules/export/index.php" class="nav-item <?php echo $current_module == 'export' ? 'active' : ''; ?>">
            <i class="fas fa-download"></i>
            <span>Export Data</span>
        </a>
        
        <?php if(isAdmin()): ?>
            <div style="padding: 1rem 1rem 0.5rem; margin-top: 0.5rem; border-top: 1px solid rgba(255,255,255,0.1); color: #bbf7d0; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 1px;">
                Administration
            </div>
            
            <a href="<?php echo $web_base_path; ?>/modules/settings/index.php" class="nav-item <?php echo $current_module == 'settings' ? 'active' : ''; ?>">
                <i class="fas fa-cog"></i>
                <span>Settings</span>
            </a>
            
            <a href="<?php echo $web_base_path; ?>/modules/users/index.php" class="nav-item <?php echo $current_module == 'users' ? 'active' : ''; ?>">
                <i class="fas fa-users-cog"></i>
                <span>User Management</span>
            </a>
            
            <a href="<?php echo $web_base_path; ?>/modules/backup/index.php" class="nav-item <?php echo $current_module == 'backup' ? 'active' : ''; ?>">
                <i class="fas fa-database"></i>
                <span>Backup & Restore</span>
            </a>
        <?php endif; ?>
        
        <div style="margin-top: 2rem; padding: 1rem 1.5rem;">
            <div style="background: rgba(251, 191, 36, 0.1); border-radius: var(--radius-lg); padding: 1rem; border-left: 4px solid var(--accent-yellow);">
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem;">
                    <i class="fas fa-leaf" style="color: #fde047;"></i>
                    <span style="color: #fef9c3; font-size: 0.875rem; font-weight: 600;">System Info</span>
                </div>
                <div style="font-size: 0.75rem; color: #bbf7d0;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.25rem;">
                        <span>Version</span>
                        <span style="color: #fef9c3;">2.0.0</span>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span>Last Backup</span>
                        <span style="color: #fef9c3;"><?php echo date('d M Y'); ?></span>
                    </div>
                </div>
            </div>
        </div>
        
        <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid rgba(255,255,255,0.1);">
            <a href="<?php echo $web_base_path; ?>/auth/logout.php" class="nav-item" style="color: #bbf7d0;">
                <i class="fas fa-sign-out-alt" style="color: #fde047;"></i>
                <span>Logout</span>
            </a>
        </div>
    </div>
</div>

<main class="main-content">
</main>