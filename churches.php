<?php
// modules/churches/churches.php - Churches SQL System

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

    // Get filters
    $filter_church = isset($_GET['filter_church']) ? trim($_GET['filter_church']) : '';
    $search_term = isset($_GET['search']) ? trim($_GET['search']) : '';

    // Set the correct include paths based on how the file is accessed
    if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
        // Accessed directly
        include_once $base_path . '/includes/header.php';
        include_once $base_path . '/includes/sidebar.php';
        $home_url = 'modules/churches/';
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

<!-- Churches SQL System Header -->
<div class="page-header">
    <h1><i class="fas fa-database" style="color: var(--secondary-green);"></i> Churches SQL System</h1>
    <div style="display: flex; gap: 0.5rem;">
        <a href="#" class="btn btn-primary" style="background-color: var(--secondary-green); border-color: var(--secondary-green);" onclick="document.getElementById('import-file').click();">
            <i class="fas fa-upload"></i> Import Database
        </a>
        <input type="file" id="import-file" style="display: none;" accept=".sql,.csv,.xlsx,.xls" onchange="handleFileImport(this)">
        <a href="#" class="btn btn-secondary" onclick="clearFilters()">
            <i class="fas fa-times"></i> Clear
        </a>
    </div>
</div>

<!-- Filter Section -->
<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-filter" style="color: var(--accent-yellow);"></i> Filter Churches</h3>
        <span class="badge badge-info" style="background-color: var(--accent-yellow); color: var(--neutral-900);">Churches Finance Committee Search</span>
    </div>
    <div class="card-body">
        <form method="GET" action="churches.php" class="filter-form" id="filter-form">
            <div style="display: flex; gap: 1rem; align-items: flex-end; flex-wrap: wrap;">
                <div style="flex: 2; min-width: 300px;">
                    <label for="filter_church" style="display: block; margin-bottom: 0.5rem; font-weight: 600;">
                        <i class="fas fa-church" style="color: var(--secondary-green);"></i> Filter Churches
                    </label>
                    <input type="text" id="filter_church" name="filter_church" class="form-control" 
                           placeholder="Enter church name or keyword..."
                           value="<?php echo htmlspecialchars($filter_church); ?>">
                </div>
                
                <div style="flex: 2; min-width: 300px;">
                    <label for="search" style="display: block; margin-bottom: 0.5rem; font-weight: 600;">
                        <i class="fas fa-search" style="color: var(--accent-yellow);"></i> Search
                    </label>
                    <input type="text" id="search" name="search" class="form-control" 
                           placeholder="Search in all registers..."
                           value="<?php echo htmlspecialchars($search_term); ?>">
                </div>
                
                <div style="display: flex; gap: 0.5rem;">
                    <button type="submit" class="btn btn-primary" style="background-color: var(--secondary-green); border-color: var(--secondary-green);">
                        <i class="fas fa-search"></i> Filter
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="clearFilters()">
                        <i class="fas fa-times"></i> Clear
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Results Section -->
<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-list" style="color: var(--accent-yellow);"></i> Results</h3>
        <span class="badge badge-success" style="background-color: var(--secondary-green);">Import Database - After the database has been imported successfully Show the results of.</span>
    </div>
    <div class="card-body">
        <!-- Success Message (shown after import) -->
        <?php if(isset($_GET['import_success'])): ?>
        <div class="alert alert-success" style="margin-bottom: 1.5rem;">
            <i class="fas fa-check-circle"></i> Database imported successfully! Showing results below.
        </div>
        <?php endif; ?>

        <!-- Main Grid Layout Based on Word Document -->
        <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 1.5rem;">
            
            <!-- ALL INFO - Full width card at top -->
            <div style="grid-column: 1 / -1;">
                <div class="card" style="border-left: 4px solid var(--secondary-green);">
                    <div class="card-header" style="background: linear-gradient(135deg, var(--secondary-green), #0f766e); color: white;">
                        <h3 style="margin: 0; color: white;"><i class="fas fa-info-circle"></i> ALL INFO</h3>
                    </div>
                    <div class="card-body">
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem;">
                            <div><i class="fas fa-church" style="color: var(--secondary-green);"></i> Total Churches: <strong>0</strong></div>
                            <div><i class="fas fa-users" style="color: var(--secondary-green);"></i> Total Members: <strong>0</strong></div>
                            <div><i class="fas fa-hand-holding-usd" style="color: var(--secondary-green);"></i> Total Income: <strong>P0.00</strong></div>
                            <div><i class="fas fa-file-invoice" style="color: var(--secondary-green);"></i> Total Expenditure: <strong>P0.00</strong></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- INCOME & EXPENDITURE - MORUTI -->
            <div>
                <div class="card" style="height: 100%; border-left: 4px solid var(--accent-yellow);">
                    <div class="card-header" style="background-color: var(--accent-yellow); color: var(--neutral-900);">
                        <h3 style="margin: 0;"><i class="fas fa-chart-line"></i> INCOME & EXPENDITURE - MORUTI</h3>
                    </div>
                    <div class="card-body">
                        <table class="table" style="width: 100%; font-size: 0.9rem;">
                            <thead>
                                <tr>
                                    <th>Description</th>
                                    <th>Income (P)</th>
                                    <th>Expenditure (P)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Tithes & Offerings</td>
                                    <td>0.00</td>
                                    <td>-</td>
                                </tr>
                                <tr>
                                    <td>Projects</td>
                                    <td>0.00</td>
                                    <td>-</td>
                                </tr>
                                <tr>
                                    <td>Operational Costs</td>
                                    <td>-</td>
                                    <td>0.00</td>
                                </tr>
                                <tr>
                                    <td>Ministry Expenses</td>
                                    <td>-</td>
                                    <td>0.00</td>
                                </tr>
                                <tr style="font-weight: 700; background-color: var(--neutral-100);">
                                    <td>Total</td>
                                    <td>0.00</td>
                                    <td>0.00</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- INCOME & EXPENDITURE - MASOGANA -->
            <div>
                <div class="card" style="height: 100%; border-left: 4px solid var(--secondary-green);">
                    <div class="card-header" style="background-color: var(--secondary-green); color: white;">
                        <h3 style="margin: 0; color: white;"><i class="fas fa-chart-line"></i> INCOME & EXPENDITURE - MASOGANA</h3>
                    </div>
                    <div class="card-body">
                        <table class="table" style="width: 100%; font-size: 0.9rem;">
                            <thead>
                                <tr>
                                    <th>Description</th>
                                    <th>Income (P)</th>
                                    <th>Expenditure (P)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Tithes & Offerings</td>
                                    <td>0.00</td>
                                    <td>-</td>
                                </tr>
                                <tr>
                                    <td>Projects</td>
                                    <td>0.00</td>
                                    <td>-</td>
                                </tr>
                                <tr>
                                    <td>Operational Costs</td>
                                    <td>-</td>
                                    <td>0.00</td>
                                </tr>
                                <tr>
                                    <td>Ministry Expenses</td>
                                    <td>-</td>
                                    <td>0.00</td>
                                </tr>
                                <tr style="font-weight: 700; background-color: var(--neutral-100);">
                                    <td>Total</td>
                                    <td>0.00</td>
                                    <td>0.00</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- ASSETS REGISTER -->
            <div>
                <div class="card" style="height: 100%; border-left: 4px solid var(--accent-yellow);">
                    <div class="card-header" style="background-color: var(--accent-yellow); color: var(--neutral-900);">
                        <h3 style="margin: 0;"><i class="fas fa-building"></i> ASSETS REGISTER</h3>
                    </div>
                    <div class="card-body">
                        <table class="table" style="width: 100%; font-size: 0.9rem;">
                            <thead>
                                <tr>
                                    <th>Asset</th>
                                    <th>Value (P)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr><td>Church Building</td><td>0.00</td></tr>
                                <tr><td>Vehicles</td><td>0.00</td></tr>
                                <tr><td>Furniture</td><td>0.00</td></tr>
                                <tr><td>Equipment</td><td>0.00</td></tr>
                                <tr><td>Land</td><td>0.00</td></tr>
                                <tr style="font-weight: 700; background-color: var(--neutral-100);">
                                    <td>Total</td>
                                    <td>0.00</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- COMMITTEE MEMBERS REGISTER with all Lekgotlas -->
            <div>
                <div class="card" style="height: 100%; border-left: 4px solid var(--secondary-green);">
                    <div class="card-header" style="background-color: var(--secondary-green); color: white;">
                        <h3 style="margin: 0; color: white;"><i class="fas fa-users-cog"></i> COMMITTEE MEMBERS REGISTER</h3>
                    </div>
                    <div class="card-body">
                        <div style="display: grid; gap: 0.75rem;">
                            <div style="padding: 0.5rem; background-color: var(--neutral-100); border-radius: var(--radius-md);">
                                <i class="fas fa-user-tie" style="color: var(--accent-yellow);"></i> <strong>Lekgotla La Moruti</strong>
                                <div style="font-size: 0.85rem; color: var(--neutral-600); margin-top: 0.25rem;">Pastor: Not assigned • Members: 0</div>
                            </div>
                            <div style="padding: 0.5rem; background-color: var(--neutral-100); border-radius: var(--radius-md);">
                                <i class="fas fa-users" style="color: var(--accent-yellow);"></i> <strong>Lekgotla La Masogana</strong>
                                <div style="font-size: 0.85rem; color: var(--neutral-600); margin-top: 0.25rem;">Chairperson: Not assigned • Members: 0</div>
                            </div>
                            <div style="padding: 0.5rem; background-color: var(--neutral-100); border-radius: var(--radius-md);">
                                <i class="fas fa-female" style="color: var(--accent-yellow);"></i> <strong>Lekgotla La Bomme</strong>
                                <div style="font-size: 0.85rem; color: var(--neutral-600); margin-top: 0.25rem;">Chairperson: Not assigned • Members: 0</div>
                            </div>
                            <div style="padding: 0.5rem; background-color: var(--neutral-100); border-radius: var(--radius-md);">
                                <i class="fas fa-hand-holding-heart" style="color: var(--accent-yellow);"></i> <strong>Lekgotla La Baipereki</strong>
                                <div style="font-size: 0.85rem; color: var(--neutral-600); margin-top: 0.25rem;">Chairperson: Not assigned • Members: 0</div>
                            </div>
                            <div style="padding: 0.5rem; background-color: var(--neutral-100); border-radius: var(--radius-md);">
                                <i class="fas fa-child" style="color: var(--accent-yellow);"></i> <strong>Lekgotla La Lcdc</strong>
                                <div style="font-size: 0.85rem; color: var(--neutral-600); margin-top: 0.25rem;">Chairperson: Not assigned • Members: 0</div>
                            </div>
                            <div style="padding: 0.5rem; background-color: var(--neutral-100); border-radius: var(--radius-md);">
                                <i class="fas fa-graduation-cap" style="color: var(--accent-yellow);"></i> <strong>Lekgotla La Bursary</strong>
                                <div style="font-size: 0.85rem; color: var(--neutral-600); margin-top: 0.25rem;">Chairperson: Not assigned • Members: 0</div>
                            </div>
                            <div style="padding: 0.5rem; background-color: var(--neutral-100); border-radius: var(--radius-md);">
                                <i class="fas fa-chalkboard-teacher" style="color: var(--accent-yellow);"></i> <strong>Lekgotla La Sunday School</strong>
                                <div style="font-size: 0.85rem; color: var(--neutral-600); margin-top: 0.25rem;">Superintendent: Not assigned • Teachers: 0</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SUNDAY SCHOOL -->
            <div>
                <div class="card" style="height: 100%; border-left: 4px solid var(--accent-yellow);">
                    <div class="card-header" style="background-color: var(--accent-yellow); color: var(--neutral-900);">
                        <h3 style="margin: 0;"><i class="fas fa-child"></i> SUNDAY SCHOOL</h3>
                    </div>
                    <div class="card-body">
                        <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem;">
                            <div>
                                <div style="color: var(--neutral-500); font-size: 0.875rem;">Teachers</div>
                                <div style="font-size: 1.5rem; font-weight: 700; color: var(--secondary-green);">0</div>
                            </div>
                            <div>
                                <div style="color: var(--neutral-500); font-size: 0.875rem;">Students</div>
                                <div style="font-size: 1.5rem; font-weight: 700; color: var(--secondary-green);">0</div>
                            </div>
                            <div>
                                <div style="color: var(--neutral-500); font-size: 0.875rem;">Classes</div>
                                <div style="font-size: 1.5rem; font-weight: 700; color: var(--accent-yellow);">0</div>
                            </div>
                            <div>
                                <div style="color: var(--neutral-500); font-size: 0.875rem;">Attendance</div>
                                <div style="font-size: 1.5rem; font-weight: 700; color: var(--accent-yellow);">0</div>
                            </div>
                        </div>
                        <div style="margin-top: 1rem;">
                            <table class="table" style="width: 100%; font-size: 0.85rem;">
                                <tr><td>Beginners (0-3 yrs)</td><td>0</td></tr>
                                <tr><td>Primary (4-7 yrs)</td><td>0</td></tr>
                                <tr><td>Juniors (8-12 yrs)</td><td>0</td></tr>
                                <tr><td>Youth (13-18 yrs)</td><td>0</td></tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- KOLOBETSO & KAMOGELO -->
            <div>
                <div class="card" style="height: 100%; border-left: 4px solid var(--secondary-green);">
                    <div class="card-header" style="background-color: var(--secondary-green); color: white;">
                        <h3 style="margin: 0; color: white;"><i class="fas fa-water"></i> KOLOBETSO & KAMOGELO</h3>
                    </div>
                    <div class="card-body">
                        <div style="display: grid; gap: 1rem;">
                            <div>
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <span><i class="fas fa-baby"></i> Infant Baptisms</span>
                                    <span style="font-weight: 700;">0</span>
                                </div>
                                <div style="height: 8px; background: var(--neutral-200); border-radius: 4px; margin-top: 4px;">
                                    <div style="width: 0%; height: 8px; background: var(--secondary-green); border-radius: 4px;"></div>
                                </div>
                            </div>
                            <div>
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <span><i class="fas fa-user"></i> Adult Baptisms</span>
                                    <span style="font-weight: 700;">0</span>
                                </div>
                                <div style="height: 8px; background: var(--neutral-200); border-radius: 4px; margin-top: 4px;">
                                    <div style="width: 0%; height: 8px; background: var(--secondary-green); border-radius: 4px;"></div>
                                </div>
                            </div>
                            <div>
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <span><i class="fas fa-handshake"></i> Confirmations</span>
                                    <span style="font-weight: 700;">0</span>
                                </div>
                                <div style="height: 8px; background: var(--neutral-200); border-radius: 4px; margin-top: 4px;">
                                    <div style="width: 0%; height: 8px; background: var(--accent-yellow); border-radius: 4px;"></div>
                                </div>
                            </div>
                            <div>
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <span><i class="fas fa-church"></i> New Members</span>
                                    <span style="font-weight: 700;">0</span>
                                </div>
                                <div style="height: 8px; background: var(--neutral-200); border-radius: 4px; margin-top: 4px;">
                                    <div style="width: 0%; height: 8px; background: var(--accent-yellow); border-radius: 4px;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- MEMBERS REGISTER -->
            <div>
                <div class="card" style="height: 100%; border-left: 4px solid var(--accent-yellow);">
                    <div class="card-header" style="background-color: var(--accent-yellow); color: var(--neutral-900);">
                        <h3 style="margin: 0;"><i class="fas fa-users"></i> MEMBERS REGISTER</h3>
                    </div>
                    <div class="card-body">
                        <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem; margin-bottom: 1rem;">
                            <div style="text-align: center; padding: 1rem; background: var(--neutral-100); border-radius: var(--radius-md);">
                                <div style="font-size: 2rem; font-weight: 700; color: var(--secondary-green);">0</div>
                                <div style="font-size: 0.875rem; color: var(--neutral-600);">Total Members</div>
                            </div>
                            <div style="text-align: center; padding: 1rem; background: var(--neutral-100); border-radius: var(--radius-md);">
                                <div style="font-size: 2rem; font-weight: 700; color: var(--accent-yellow);">0</div>
                                <div style="font-size: 0.875rem; color: var(--neutral-600);">Active</div>
                            </div>
                        </div>
                        <table class="table" style="width: 100%; font-size: 0.85rem;">
                            <tr><td>Male</td><td>0</td><td>Female</td><td>0</td></tr>
                            <tr><td>Children (0-12)</td><td>0</td><td>Youth (13-25)</td><td>0</td></tr>
                            <tr><td>Adults (26-59)</td><td>0</td><td>Elders (60+)</td><td>0</td></tr>
                        </table>
                    </div>
                </div>
            </div>

            <!-- INCIDENTS OR CASES REGISTER -->
            <div style="grid-column: 1 / -1;">
                <div class="card" style="border-left: 4px solid var(--secondary-green);">
                    <div class="card-header" style="background: linear-gradient(135deg, var(--secondary-green), #0f766e); color: white;">
                        <h3 style="margin: 0; color: white;"><i class="fas fa-exclamation-triangle"></i> INCIDENTS OR CASES REGISTER</h3>
                    </div>
                    <div class="card-body">
                        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem;">
                            <div style="padding: 1rem; background: var(--neutral-100); border-radius: var(--radius-md);">
                                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem;">
                                    <i class="fas fa-clock" style="color: var(--accent-yellow);"></i>
                                    <span style="font-weight: 600;">Pending</span>
                                </div>
                                <div style="font-size: 1.5rem; font-weight: 700; color: var(--accent-yellow);">0</div>
                            </div>
                            <div style="padding: 1rem; background: var(--neutral-100); border-radius: var(--radius-md);">
                                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem;">
                                    <i class="fas fa-spinner" style="color: var(--secondary-green);"></i>
                                    <span style="font-weight: 600;">In Progress</span>
                                </div>
                                <div style="font-size: 1.5rem; font-weight: 700; color: var(--secondary-green);">0</div>
                            </div>
                            <div style="padding: 1rem; background: var(--neutral-100); border-radius: var(--radius-md);">
                                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem;">
                                    <i class="fas fa-check-circle" style="color: var(--secondary-green);"></i>
                                    <span style="font-weight: 600;">Resolved</span>
                                </div>
                                <div style="font-size: 1.5rem; font-weight: 700; color: var(--secondary-green);">0</div>
                            </div>
                        </div>
                        
                        <!-- Recent Cases Table -->
                        <div style="margin-top: 1.5rem;">
                            <table class="table" style="width: 100%;">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Case/Incident</th>
                                        <th>Type</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td colspan="4" style="text-align: center; padding: 2rem; color: var(--neutral-500);">
                                            <i class="fas fa-folder-open" style="font-size: 2rem; margin-bottom: 0.5rem;"></i>
                                            <br>No incidents or cases recorded
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript for handling import and filters -->
<script>
function handleFileImport(input) {
    if (input.files && input.files[0]) {
        const file = input.files[0];
        const formData = new FormData();
        formData.append('database_file', file);
        
        // Show loading state
        showLoading('Importing database...');
        
        // Simulate import (replace with actual AJAX call)
        setTimeout(() => {
            hideLoading();
            // Redirect to show imported results
            window.location.href = 'churches.php?import_success=1';
        }, 2000);
    }
}

function clearFilters() {
    document.getElementById('filter_church').value = '';
    document.getElementById('search').value = '';
    document.getElementById('filter-form').submit();
}

function showLoading(message) {
    const loader = document.createElement('div');
    loader.id = 'import-loader';
    loader.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.5);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 9999;
    `;
    loader.innerHTML = `
        <div style="background: white; padding: 2rem; border-radius: var(--radius-lg); text-align: center;">
            <i class="fas fa-spinner fa-spin" style="font-size: 3rem; color: var(--secondary-green); margin-bottom: 1rem;"></i>
            <p style="margin: 0; font-weight: 600;">${message}</p>
        </div>
    `;
    document.body.appendChild(loader);
}

function hideLoading() {
    const loader = document.getElementById('import-loader');
    if (loader) {
        loader.remove();
    }
}
</script>

<!-- Additional styles to match members.php -->
<style>
.card {
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 16px rgba(0,0,0,0.1);
}

.table {
    width: 100%;
    border-collapse: collapse;
}

.table th,
.table td {
    padding: 0.75rem;
    text-align: left;
    border-bottom: 1px solid var(--neutral-200);
}

.table th {
    background-color: var(--neutral-100);
    font-weight: 600;
    color: var(--neutral-700);
}

.badge {
    padding: 0.35rem 0.65rem;
    border-radius: var(--radius-md);
    font-size: 0.75rem;
    font-weight: 600;
}

.alert {
    padding: 1rem;
    border-radius: var(--radius-md);
    margin-bottom: 1rem;
}

.alert-success {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}
</style>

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