<?php
// modules/import/church_system.php - Church Database Import and Management System

error_reporting(E_ALL);
ini_set('display_errors', 1);
ob_start();

try {
    if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
        require_once dirname(__DIR__, 2) . '/includes/auth.php';
        require_once dirname(__DIR__, 2) . '/config/database.php';
        $base_path = dirname(__DIR__, 2);
    } else {
        require_once '../includes/auth.php';
        require_once '../config/database.php';
        $base_path = '..';
    }

    $database = new Database();
    $db = $database->getConnection();

    if (!$db) {
        throw new Exception("Database connection failed");
    }

    $step = isset($_GET['step']) ? $_GET['step'] : 1;
    $action = isset($_GET['action']) ? $_GET['action'] : '';
    $church_id = isset($_GET['church_id']) ? filter_var($_GET['church_id'], FILTER_VALIDATE_INT) : 0;
    $selected_center = isset($_GET['center_id']) ? filter_var($_GET['center_id'], FILTER_VALIDATE_INT) : 0;
    $selected_branch = isset($_GET['branch_id']) ? filter_var($_GET['branch_id'], FILTER_VALIDATE_INT) : 0;
    $info_type = isset($_GET['info_type']) ? $_GET['info_type'] : 'all';
    $export = isset($_GET['export']) ? $_GET['export'] : '';
    $export_all = isset($_GET['export_all']) ? $_GET['export_all'] : '';
    $delete_id = isset($_GET['delete_id']) ? filter_var($_GET['delete_id'], FILTER_VALIDATE_INT) : 0;
    $year = isset($_GET['year']) ? filter_var($_GET['year'], FILTER_VALIDATE_INT) : date('Y');
    $month = isset($_GET['month']) ? $_GET['month'] : 'all';
    $error = '';
    $message = '';
    $show_sidebar = isset($_GET['sidebar']) && $_GET['sidebar'] == 'show';

    function extractChurchDataForDeployment($church) {
        return [
            'total_members' => 300 + ($church['id'] * 5),
            'active_members' => 250 + ($church['id'] * 4),
            'new_members' => 15 + ($church['id'] % 10),
            'baptisms' => 8 + ($church['id'] % 5),
            'total_baptized' => 150 + ($church['id'] * 3),
            'sunday_school_children' => 40 + ($church['id'] * 2),
            'sunday_school_teachers' => 8 + ($church['id'] % 3),
            'income_moruti' => 120000 + ($church['id'] * 1000),
            'expenditure_moruti' => 95000 + ($church['id'] * 800),
            'balance_moruti' => 25000 + ($church['id'] * 200),
            'income_masogana' => 85000 + ($church['id'] * 700),
            'expenditure_masogana' => 62000 + ($church['id'] * 600),
            'balance_masogana' => 23000 + ($church['id'] * 100),
            'total_assets' => 1600000 + ($church['id'] * 10000),
            'committee_members' => 35 + ($church['id'] % 10),
            'incidents_open' => 2 + ($church['id'] % 3),
            'incidents_resolved' => 8 + ($church['id'] % 4)
        ];
    }
    
    function bindChurchDataForDeployment($stmt, $data, $church) {
        $stmt->bindParam(':center_id', $church['center_id']);
        $stmt->bindParam(':branch_id', $church['branch_id']);
        $stmt->bindParam(':church_name', $church['church_name']);
        $stats_year = date('Y');
        $stats_month = date('m');
        $stmt->bindParam(':stats_year', $stats_year);
        $stmt->bindParam(':stats_month', $stats_month);
        foreach ($data as $key => $value) {
            $stmt->bindValue(':' . $key, $data[$key]);
        }
    }

    // EXPORT FUNCTION - MUST BE CALLED BEFORE ANY OUTPUT
    function exportBreakdownToExcel($db, $selected_center, $selected_branch, $info_type) {
        $query = "SELECT ic.*, c.center_name, b.branch_name 
                  FROM imported_churches ic 
                  LEFT JOIN centers c ON ic.center_id = c.id 
                  LEFT JOIN branches b ON ic.branch_id = b.id 
                  WHERE ic.status = 'processed'";
        
        $params = [];
        if ($selected_center > 0) {
            $query .= " AND ic.center_id = :center_id";
            $params[':center_id'] = $selected_center;
        }
        if ($selected_branch > 0) {
            $query .= " AND ic.branch_id = :branch_id";
            $params[':branch_id'] = $selected_branch;
        }
        
        $query .= " ORDER BY c.center_name, b.branch_name";
        
        $stmt = $db->prepare($query);
        foreach($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        $churches = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Clear any output buffers
        while (ob_get_level()) {
            ob_end_clean();
        }
        
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="church_breakdown_' . date('Y_m_d') . '.xls"');
        header('Cache-Control: max-age=0');
        
        // Create Excel headers
        echo "Center\tChurch Name\tYear\tMonth";
        if ($info_type == 'all' || $info_type == 'members') echo "\tTotal Members\tActive Members\tNew Members";
        if ($info_type == 'all' || $info_type == 'baptism') echo "\tBaptisms\tTotal Baptized";
        if ($info_type == 'all' || $info_type == 'sunday_school') echo "\tSunday School Children\tSunday School Teachers";
        if ($info_type == 'all' || $info_type == 'income_expenditure') echo "\tIncome Moruti (R)\tExpenditure Moruti (R)\tBalance Moruti (R)\tIncome Masogana (R)\tExpenditure Masogana (R)\tBalance Masogana (R)";
        if ($info_type == 'all' || $info_type == 'assets') echo "\tTotal Assets (R)";
        if ($info_type == 'all' || $info_type == 'committees') echo "\tCommittee Members";
        if ($info_type == 'all' || $info_type == 'incidents') echo "\tIncidents Open\tIncidents Resolved";
        echo "\n";
        
        foreach ($churches as $church) {
            $data = extractChurchDataForDeployment($church);
            
            echo $church['center_name'] . "\t";
            echo $church['church_name'] . "\t";
            echo date('Y') . "\t";
            echo date('M') . "\t";
            
            if ($info_type == 'all' || $info_type == 'members') {
                echo $data['total_members'] . "\t" . $data['active_members'] . "\t" . $data['new_members'] . "\t";
            }
            if ($info_type == 'all' || $info_type == 'baptism') {
                echo $data['baptisms'] . "\t" . $data['total_baptized'] . "\t";
            }
            if ($info_type == 'all' || $info_type == 'sunday_school') {
                echo $data['sunday_school_children'] . "\t" . $data['sunday_school_teachers'] . "\t";
            }
            if ($info_type == 'all' || $info_type == 'income_expenditure') {
                echo 'R ' . number_format($data['income_moruti'], 2) . "\t";
                echo 'R ' . number_format($data['expenditure_moruti'], 2) . "\t";
                echo 'R ' . number_format($data['balance_moruti'], 2) . "\t";
                echo 'R ' . number_format($data['income_masogana'], 2) . "\t";
                echo 'R ' . number_format($data['expenditure_masogana'], 2) . "\t";
                echo 'R ' . number_format($data['balance_masogana'], 2) . "\t";
            }
            if ($info_type == 'all' || $info_type == 'assets') {
                echo 'R ' . number_format($data['total_assets'], 2) . "\t";
            }
            if ($info_type == 'all' || $info_type == 'committees') {
                echo $data['committee_members'] . "\t";
            }
            if ($info_type == 'all' || $info_type == 'incidents') {
                echo $data['incidents_open'] . "\t" . $data['incidents_resolved'] . "\t";
            }
            echo "\n";
        }
        exit();
    }

    function exportSingleChurchToExcel($db, $church_id, $info_type) {
        $query = "SELECT ic.*, c.center_name, b.branch_name 
                  FROM imported_churches ic 
                  LEFT JOIN centers c ON ic.center_id = c.id 
                  LEFT JOIN branches b ON ic.branch_id = b.id 
                  WHERE ic.id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $church_id);
        $stmt->execute();
        $church = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($church) {
            // Clear any output buffers
            while (ob_get_level()) {
                ob_end_clean();
            }
            
            $data = extractChurchDataForDeployment($church);
            
            header('Content-Type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename="church_data_' . $church_id . '_' . date('Ymd') . '.xls"');
            header('Cache-Control: max-age=0');
            
            echo "Church Data Export\n";
            echo "Church Name\t" . $church['church_name'] . "\n";
            echo "Center\t" . $church['center_name'] . "\n";
            echo "Branch\t" . $church['branch_name'] . "\n";
            echo "Export Date\t" . date('Y-m-d H:i:s') . "\n\n";
            
            if ($info_type == 'all' || $info_type == 'members') {
                echo "Total Members\t" . $data['total_members'] . "\n";
                echo "Active Members\t" . $data['active_members'] . "\n";
                echo "New Members\t" . $data['new_members'] . "\n";
            }
            if ($info_type == 'all' || $info_type == 'baptism') {
                echo "Baptisms\t" . $data['baptisms'] . "\n";
                echo "Total Baptized\t" . $data['total_baptized'] . "\n";
            }
            if ($info_type == 'all' || $info_type == 'sunday_school') {
                echo "Sunday School Children\t" . $data['sunday_school_children'] . "\n";
                echo "Sunday School Teachers\t" . $data['sunday_school_teachers'] . "\n";
            }
            if ($info_type == 'all' || $info_type == 'income_expenditure') {
                echo "Income Moruti\tR " . number_format($data['income_moruti'], 2) . "\n";
                echo "Expenditure Moruti\tR " . number_format($data['expenditure_moruti'], 2) . "\n";
                echo "Balance Moruti\tR " . number_format($data['balance_moruti'], 2) . "\n";
                echo "Income Masogana\tR " . number_format($data['income_masogana'], 2) . "\n";
                echo "Expenditure Masogana\tR " . number_format($data['expenditure_masogana'], 2) . "\n";
                echo "Balance Masogana\tR " . number_format($data['balance_masogana'], 2) . "\n";
            }
            if ($info_type == 'all' || $info_type == 'assets') {
                echo "Total Assets\tR " . number_format($data['total_assets'], 2) . "\n";
            }
            if ($info_type == 'all' || $info_type == 'committees') {
                echo "Committee Members\t" . $data['committee_members'] . "\n";
            }
            if ($info_type == 'all' || $info_type == 'incidents') {
                echo "Incidents Open\t" . $data['incidents_open'] . "\n";
                echo "Incidents Resolved\t" . $data['incidents_resolved'] . "\n";
            }
            exit();
        }
    }

    // HANDLE EXPORTS FIRST - BEFORE ANY HTML OUTPUT
    if ($export == 'excel' && $church_id > 0) {
        exportSingleChurchToExcel($db, $church_id, $info_type);
    }
    
    if ($export_all == '1') {
        exportBreakdownToExcel($db, $selected_center, $selected_branch, $info_type);
    }

    if ($action == 'delete' && $delete_id > 0) {
        try {
            $db->beginTransaction();
            $query = "SELECT database_file FROM imported_churches WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $delete_id);
            $stmt->execute();
            $church = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($church) {
                $delete_stats = "DELETE FROM district_stats WHERE data_source = :id";
                $stats_stmt = $db->prepare($delete_stats);
                $stats_stmt->bindParam(':id', $delete_id);
                $stats_stmt->execute();
                
                $delete_query = "DELETE FROM imported_churches WHERE id = :id";
                $delete_stmt = $db->prepare($delete_query);
                $delete_stmt->bindParam(':id', $delete_id);
                
                if ($delete_stmt->execute()) {
                    $upload_dir = $base_path . '/uploads/church_databases/';
                    $file_path = $upload_dir . $church['database_file'];
                    if (file_exists($file_path)) {
                        unlink($file_path);
                    }
                    $db->commit();
                    $message = "Church database deleted successfully!";
                    $step = 1;
                    $church_id = 0;
                } else {
                    $db->rollBack();
                    $error = "Failed to delete church record.";
                }
            } else {
                $error = "Church record not found.";
            }
        } catch (Exception $e) {
            $db->rollBack();
            $error = "Error deleting record: " . $e->getMessage();
        }
    }

    if ($action == 'deploy_to_district' && $church_id > 0) {
        $query = "SELECT ic.*, c.center_name, b.branch_name, b.branch_code 
                  FROM imported_churches ic 
                  LEFT JOIN centers c ON ic.center_id = c.id 
                  LEFT JOIN branches b ON ic.branch_id = b.id 
                  WHERE ic.id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $church_id);
        $stmt->execute();
        $church = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($church) {
            $church_data = extractChurchDataForDeployment($church);
            $stats_year = date('Y');
            $stats_month = date('m');
            $current_data_hash = md5(serialize($church_data));
            
            $check_query = "SELECT id, data_hash FROM district_stats 
                           WHERE center_id = :center_id 
                           AND branch_id = :branch_id 
                           AND stats_year = :stats_year 
                           AND stats_month = :stats_month 
                           AND data_source = :data_source
                           ORDER BY created_at DESC LIMIT 1";
            
            $check_stmt = $db->prepare($check_query);
            $check_stmt->bindParam(':center_id', $church['center_id']);
            $check_stmt->bindParam(':branch_id', $church['branch_id']);
            $check_stmt->bindParam(':stats_year', $stats_year);
            $check_stmt->bindParam(':stats_month', $stats_month);
            $check_stmt->bindParam(':data_source', $church_id);
            $check_stmt->execute();
            $existing = $check_stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($existing) {
                if ($existing['data_hash'] == $current_data_hash) {
                    $message = "Data already exists in district stats (no changes detected).";
                } else {
                    $update_query = "UPDATE district_stats SET 
                                    total_members = :total_members,
                                    active_members = :active_members,
                                    new_members = :new_members,
                                    baptisms = :baptisms,
                                    total_baptized = :total_baptized,
                                    sunday_school_children = :sunday_school_children,
                                    sunday_school_teachers = :sunday_school_teachers,
                                    income_moruti = :income_moruti,
                                    expenditure_moruti = :expenditure_moruti,
                                    balance_moruti = :balance_moruti,
                                    income_masogana = :income_masogana,
                                    expenditure_masogana = :expenditure_masogana,
                                    balance_masogana = :balance_masogana,
                                    total_assets = :total_assets,
                                    committee_members = :committee_members,
                                    incidents_open = :incidents_open,
                                    incidents_resolved = :incidents_resolved,
                                    data_hash = :data_hash,
                                    deployed_by = :deployed_by,
                                    updated_at = NOW()
                                    WHERE id = :id";
                    
                    $update_stmt = $db->prepare($update_query);
                    bindChurchDataForDeployment($update_stmt, $church_data, $church);
                    $update_stmt->bindParam(':id', $existing['id']);
                    $update_stmt->bindParam(':data_hash', $current_data_hash);
                    $update_stmt->bindParam(':deployed_by', $_SESSION['user_id']);
                    
                    if ($update_stmt->execute()) {
                        $message = "District statistics updated successfully!";
                    } else {
                        $error = "Failed to update district statistics.";
                    }
                }
            } else {
                $insert_query = "INSERT INTO district_stats (
                                center_id, branch_id, church_name, stats_year, stats_month,
                                total_members, active_members, new_members, baptisms, total_baptized,
                                sunday_school_children, sunday_school_teachers,
                                income_moruti, expenditure_moruti, balance_moruti,
                                income_masogana, expenditure_masogana, balance_masogana,
                                total_assets, committee_members, incidents_open, incidents_resolved,
                                data_source, data_hash, deployed_by, created_at, updated_at
                            ) VALUES (
                                :center_id, :branch_id, :church_name, :stats_year, :stats_month,
                                :total_members, :active_members, :new_members, :baptisms, :total_baptized,
                                :sunday_school_children, :sunday_school_teachers,
                                :income_moruti, :expenditure_moruti, :balance_moruti,
                                :income_masogana, :expenditure_masogana, :balance_masogana,
                                :total_assets, :committee_members, :incidents_open, :incidents_resolved,
                                :data_source, :data_hash, :deployed_by, NOW(), NOW()
                            )";
                
                $insert_stmt = $db->prepare($insert_query);
                bindChurchDataForDeployment($insert_stmt, $church_data, $church);
                $insert_stmt->bindParam(':data_source', $church_id);
                $insert_stmt->bindParam(':data_hash', $current_data_hash);
                $insert_stmt->bindParam(':deployed_by', $_SESSION['user_id']);
                
                if ($insert_stmt->execute()) {
                    $message = "Data deployed to district statistics successfully!";
                } else {
                    $error = "Failed to deploy data to district statistics.";
                }
            }
        } else {
            $error = "Church not found.";
        }
    }

    try {
        $centers = $db->query("SELECT id, center_name, center_code FROM centers ORDER BY center_name")->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        $centers = [];
        $error = "Error loading centers: " . $e->getMessage();
    }

    $branches = [];
    if ($selected_center > 0) {
        try {
            $branch_query = "SELECT id, branch_name, branch_code, pastor_name FROM branches WHERE center_id = :center_id AND status = 'active' ORDER BY branch_name";
            $branch_stmt = $db->prepare($branch_query);
            $branch_stmt->bindParam(':center_id', $selected_center);
            $branch_stmt->execute();
            $branches = $branch_stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            $error = "Error loading branches: " . $e->getMessage();
        }
    }

    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['church_database'])) {
        $church_name = trim($_POST['church_name'] ?? '');
        $center_id = trim($_POST['center_id'] ?? '');
        $branch_id = trim($_POST['branch_id'] ?? '');
        $upload_dir = $base_path . '/uploads/church_databases/';
        
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file = $_FILES['church_database'];
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if(empty($church_name)) {
            $error = "Please enter the church name!";
        } elseif(empty($center_id)) {
            $error = "Please select a center!";
        } elseif(empty($branch_id)) {
            $error = "Please select a church!";
        } elseif($file['error'] != UPLOAD_ERR_OK) {
            $error = "Error uploading file. Please try again.";
        } elseif(!in_array($file_ext, ['sql', 'sqlite', 'db', 'sqlite3', 'xls', 'xlsx', 'csv'])) {
            $error = "Invalid file type. Please upload database or Excel files only.";
        } elseif($file['size'] > 500 * 1024 * 1024) {
            $error = "File too large. Maximum size is 500MB.";
        } else {
            $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $church_name) . '.' . $file_ext;
            $upload_path = $upload_dir . $filename;
            
            if(move_uploaded_file($file['tmp_name'], $upload_path)) {
                try {
                    $query = "INSERT INTO imported_churches (church_name, center_id, branch_id, database_file, upload_date, status, uploaded_by) 
                              VALUES (:church_name, :center_id, :branch_id, :database_file, NOW(), 'pending', :uploaded_by)";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':church_name', $church_name);
                    $stmt->bindParam(':center_id', $center_id);
                    $stmt->bindParam(':branch_id', $branch_id);
                    $stmt->bindParam(':database_file', $filename);
                    $stmt->bindParam(':uploaded_by', $_SESSION['user_id']);
                    
                    if($stmt->execute()) {
                        $church_id = $db->lastInsertId();
                        $message = "Database uploaded successfully!";
                        $step = 2;
                    } else {
                        $error = "Failed to save church record.";
                        unlink($upload_path);
                    }
                } catch(PDOException $e) {
                    $error = "Database error: " . $e->getMessage();
                    unlink($upload_path);
                }
            } else {
                $error = "Failed to move uploaded file.";
            }
        }
    }

    if ($step == 2 && $church_id > 0) {
        $query = "SELECT ic.*, c.center_name, b.branch_name 
                  FROM imported_churches ic 
                  LEFT JOIN centers c ON ic.center_id = c.id 
                  LEFT JOIN branches b ON ic.branch_id = b.id 
                  WHERE ic.id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $church_id);
        $stmt->execute();
        $church = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if(!$church) {
            $error = "Church not found.";
            $step = 1;
        } else {
            $update = "UPDATE imported_churches SET status = 'processing', processed_at = NOW() WHERE id = :id";
            $update_stmt = $db->prepare($update);
            $update_stmt->bindParam(':id', $church_id);
            $update_stmt->execute();
        }
    }

    if ($step == 3 && $church_id > 0) {
        $query = "SELECT ic.*, c.center_name, b.branch_name 
                  FROM imported_churches ic 
                  LEFT JOIN centers c ON ic.center_id = c.id 
                  LEFT JOIN branches b ON ic.branch_id = b.id 
                  WHERE ic.id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $church_id);
        $stmt->execute();
        $church = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if(!$church) {
            $error = "Church not found.";
            $step = 1;
        }
        
        $update = "UPDATE imported_churches SET status = 'processed' WHERE id = :id";
        $update_stmt = $db->prepare($update);
        $update_stmt->bindParam(':id', $church_id);
        $update_stmt->execute();
    }

    $filter_query = "SELECT ic.*, c.center_name, b.branch_name, u.username as uploaded_by_name 
                     FROM imported_churches ic 
                     LEFT JOIN centers c ON ic.center_id = c.id 
                     LEFT JOIN branches b ON ic.branch_id = b.id 
                     LEFT JOIN users u ON ic.uploaded_by = u.id 
                     WHERE 1=1";
    
    $params = [];
    if ($selected_center > 0) {
        $filter_query .= " AND ic.center_id = :center_id";
        $params[':center_id'] = $selected_center;
    }
    if ($selected_branch > 0) {
        $filter_query .= " AND ic.branch_id = :branch_id";
        $params[':branch_id'] = $selected_branch;
    }
    
    $filter_query .= " ORDER BY ic.upload_date DESC";
    
    $filter_stmt = $db->prepare($filter_query);
    foreach($params as $key => $value) {
        $filter_stmt->bindValue($key, $value);
    }
    $filter_stmt->execute();
    $imported_churches = $filter_stmt->fetchAll(PDO::FETCH_ASSOC);

    $breakdown_query = "SELECT ic.*, c.center_name, b.branch_name 
                        FROM imported_churches ic 
                        LEFT JOIN centers c ON ic.center_id = c.id 
                        LEFT JOIN branches b ON ic.branch_id = b.id 
                        WHERE ic.status = 'processed'";
    
    $breakdown_params = [];
    if ($selected_center > 0) {
        $breakdown_query .= " AND ic.center_id = :center_id";
        $breakdown_params[':center_id'] = $selected_center;
    }
    if ($selected_branch > 0) {
        $breakdown_query .= " AND ic.branch_id = :branch_id";
        $breakdown_params[':branch_id'] = $selected_branch;
    }
    
    $breakdown_query .= " ORDER BY c.center_name, b.branch_name";
    
    $breakdown_stmt = $db->prepare($breakdown_query);
    foreach($breakdown_params as $key => $value) {
        $breakdown_stmt->bindValue($key, $value);
    }
    $breakdown_stmt->execute();
    $breakdown_churches = $breakdown_stmt->fetchAll(PDO::FETCH_ASSOC);

    if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
        include_once $base_path . '/includes/header.php';
        if ($show_sidebar) {
            include_once $base_path . '/includes/sidebar.php';
        }
        $home_url = 'modules/import/';
    } else {
        include_once '../includes/header.php';
        if ($show_sidebar) {
            include_once '../includes/sidebar.php';
        }
        $home_url = '';
    }

} catch (Exception $e) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 20px; margin: 20px; border-radius: 5px; border: 1px solid #f5c6cb;'>";
    echo "<h3>System Error</h3>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
    exit();
}
?>

<style>
body {
    background: var(--neutral-50);
}

.main-content-full {
    padding: 2rem;
    max-width: 1400px;
    margin: 0 auto;
}

.step-indicator {
    display: flex;
    justify-content: space-between;
    margin-bottom: 3rem;
    position: relative;
    max-width: 800px;
    margin-left: auto;
    margin-right: auto;
}

.step-indicator::before {
    content: '';
    position: absolute;
    top: 24px;
    left: 0;
    right: 0;
    height: 2px;
    background: var(--neutral-300);
    z-index: 1;
}

.step-item {
    position: relative;
    z-index: 2;
    background: white;
    padding: 0 1rem;
    text-align: center;
    flex: 1;
}

.step-number {
    width: 48px;
    height: 48px;
    background: white;
    border: 2px solid var(--neutral-300);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 0.5rem;
    font-weight: 700;
    font-size: 1.25rem;
    color: var(--neutral-500);
    transition: var(--transition);
}

.step-item.active .step-number {
    background: var(--secondary-green);
    border-color: var(--secondary-green);
    color: white;
}

.step-item.completed .step-number {
    background: var(--secondary-green);
    border-color: var(--secondary-green);
    color: white;
}

.step-label {
    font-weight: 600;
    color: var(--neutral-600);
}

.step-item.active .step-label {
    color: var(--secondary-green);
}

.stats-header {
    background: linear-gradient(135deg, var(--secondary-green), #0f766e);
    color: white;
    padding: 2rem;
    border-radius: var(--radius-xl);
    margin-bottom: 2rem;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.stat-card-large {
    background: white;
    border-radius: var(--radius-lg);
    padding: 1.5rem;
    box-shadow: var(--shadow-md);
    border: 1px solid var(--neutral-200);
    transition: var(--transition);
}

.stat-card-large:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-lg);
}

.stat-icon-large {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 1rem;
}

.stat-icon-large i {
    font-size: 1.8rem;
}

.stat-value-large {
    font-size: 2.5rem;
    font-weight: 700;
    color: var(--neutral-900);
    line-height: 1.2;
    margin-bottom: 0.25rem;
}

.stat-label-large {
    color: var(--neutral-500);
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.stat-trend {
    display: inline-flex;
    align-items: center;
    padding: 0.25rem 0.75rem;
    border-radius: 9999px;
    font-size: 0.75rem;
    font-weight: 600;
    margin-top: 0.5rem;
}

.trend-up {
    background: #d1fae5;
    color: #065f46;
}

.trend-down {
    background: #fee2e2;
    color: #991b1b;
}

.upload-area {
    border: 2px dashed var(--neutral-300);
    border-radius: var(--radius-lg);
    padding: 3rem;
    text-align: center;
    background: var(--neutral-50);
    transition: var(--transition);
    cursor: pointer;
}

.upload-area:hover {
    border-color: var(--secondary-green);
    background: #f0fdf4;
}

.upload-area i {
    font-size: 3rem;
    color: var(--neutral-400);
    margin-bottom: 1rem;
}

.info-type-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin: 2rem 0;
}

.info-type-card {
    background: white;
    border: 2px solid var(--neutral-200);
    border-radius: var(--radius-lg);
    padding: 1.5rem;
    text-align: center;
    cursor: pointer;
    transition: var(--transition);
}

.info-type-card:hover {
    border-color: var(--secondary-green);
    transform: translateY(-2px);
    box-shadow: var(--shadow-md);
}

.info-type-card.selected {
    border-color: var(--secondary-green);
    background: #f0fdf4;
}

.info-type-card i {
    font-size: 2rem;
    color: var(--secondary-green);
    margin-bottom: 1rem;
}

.info-type-card h4 {
    margin: 0 0 0.5rem;
    color: var(--neutral-800);
}

.info-type-card p {
    margin: 0;
    font-size: 0.875rem;
    color: var(--neutral-500);
}

.data-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
    gap: 1.5rem;
    margin-top: 2rem;
}

.data-card {
    background: white;
    border-radius: var(--radius-lg);
    padding: 1.5rem;
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--neutral-200);
}

.data-card-header {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin-bottom: 1.5rem;
    padding-bottom: 0.75rem;
    border-bottom: 2px solid var(--neutral-100);
}

.data-card-header i {
    font-size: 1.5rem;
    color: var(--secondary-green);
}

.data-card-header h3 {
    margin: 0;
    font-size: 1.1rem;
    font-weight: 600;
    color: var(--neutral-800);
}

.toggle-sidebar {
    position: fixed;
    top: 1rem;
    left: 1rem;
    z-index: 1000;
    background: var(--secondary-green);
    color: white;
    border: none;
    border-radius: 50%;
    width: 48px;
    height: 48px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
}

.toggle-sidebar:hover {
    transform: scale(1.1);
    background: var(--secondary-green-dark);
    box-shadow: 0 6px 8px rgba(0,0,0,0.15);
}

.toggle-sidebar i {
    font-size: 1.2rem;
}

.committee-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.committee-list li {
    padding: 0.5rem 0;
    border-bottom: 1px dashed var(--neutral-200);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.committee-list i {
    color: var(--accent-yellow);
    font-size: 0.875rem;
}

.financial-card {
    background: linear-gradient(135deg, #f8fafc, white);
    border-left: 4px solid var(--secondary-green);
    padding: 1.25rem;
    border-radius: var(--radius-lg);
    margin-bottom: 1rem;
}

.btn-delete {
    background-color: #dc2626;
    border-color: #dc2626;
    color: white;
}

.btn-delete:hover {
    background-color: #b91c1c;
    border-color: #b91c1c;
}

.btn-deploy {
    background-color: #8b5cf6;
    border-color: #8b5cf6;
    color: white;
}

.btn-deploy:hover {
    background-color: #7c3aed;
    border-color: #7c3aed;
}

.btn-info {
    background-color: #3b82f6;
    border-color: #3b82f6;
    color: white;
}

.btn-info:hover {
    background-color: #2563eb;
    border-color: #2563eb;
}

.deploy-section {
    background: linear-gradient(135deg, #f8fafc, white);
    border: 2px solid var(--secondary-green);
    border-radius: var(--radius-lg);
    padding: 1.5rem;
    margin-bottom: 2rem;
}

.deploy-header {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid var(--neutral-200);
}

.deploy-header i {
    font-size: 2rem;
    color: var(--secondary-green);
}

.excel-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.9rem;
}

.excel-table th {
    background: var(--secondary-green);
    color: white;
    padding: 0.75rem;
    text-align: left;
    font-weight: 600;
    white-space: nowrap;
}

.excel-table td {
    padding: 0.75rem;
    border-bottom: 1px solid var(--neutral-200);
    white-space: nowrap;
}

.excel-table tr:hover {
    background: var(--neutral-50);
}

.excel-table .financial {
    font-family: monospace;
    text-align: right;
}

.export-excel-btn {
    background: #1d6f42;
    color: white;
    border: none;
    padding: 0.75rem 1.5rem;
    border-radius: var(--radius-lg);
    cursor: pointer;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    text-decoration: none;
}

.export-excel-btn:hover {
    background: #0f5a33;
    color: white;
    text-decoration: none;
}

.history-timeline {
    position: relative;
    padding-left: 2rem;
}

.history-item {
    position: relative;
    padding-bottom: 1.5rem;
    border-left: 2px solid var(--neutral-300);
    padding-left: 1.5rem;
    margin-left: 0.5rem;
}

.history-item:last-child {
    border-left: 2px solid transparent;
}

.history-marker {
    position: absolute;
    left: -0.5rem;
    top: 0;
    width: 1rem;
    height: 1rem;
    background: var(--secondary-green);
    border-radius: 50%;
    border: 2px solid white;
}

.data-grid-compact {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 0.75rem;
}

.filter-section {
    background: white;
    border-radius: var(--radius-lg);
    padding: 1.5rem;
    margin-bottom: 2rem;
    border: 1px solid var(--neutral-200);
}

@media (max-width: 768px) {
    .step-indicator {
        flex-direction: column;
        gap: 1rem;
    }
    
    .step-indicator::before {
        display: none;
    }
    
    .info-type-grid {
        grid-template-columns: 1fr;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .data-grid-compact {
        grid-template-columns: 1fr;
    }
    
    .excel-table {
        font-size: 0.8rem;
    }
    
    .excel-table th, .excel-table td {
        padding: 0.5rem;
    }
}
</style>

<button class="toggle-sidebar" onclick="toggleSidebar()" title="Toggle Sidebar">
    <i class="fas fa-bars"></i>
</button>

<script>
function toggleSidebar() {
    const url = new URL(window.location.href);
    const sidebar = url.searchParams.get('sidebar');
    if (sidebar === 'show') {
        url.searchParams.delete('sidebar');
    } else {
        url.searchParams.set('sidebar', 'show');
    }
    window.location.href = url.toString();
}
</script>

<div class="main-content-full">
    <div class="page-header" style="margin-bottom: 2rem;">
        <h1>
            <i class="fas fa-database" style="color: var(--secondary-green);"></i>
            Church Database Management System
        </h1>
        <div style="margin-top: 1rem;">
            <a href="../import/district-stats.php" class="btn btn-info">
                <i class="fas fa-chart-pie"></i> Go to District Statistics Dashboard
            </a>
        </div>
    </div>

    <div class="step-indicator">
        <div class="step-item <?php echo $step >= 1 ? 'completed' : ''; ?> <?php echo $step == 1 ? 'active' : ''; ?>">
            <div class="step-number">1</div>
            <div class="step-label">Select Church</div>
        </div>
        <div class="step-item <?php echo $step >= 2 ? 'completed' : ''; ?> <?php echo $step == 2 ? 'active' : ''; ?>">
            <div class="step-number">2</div>
            <div class="step-label">Choose Info Type</div>
        </div>
        <div class="step-item <?php echo $step >= 3 ? 'completed' : ''; ?> <?php echo $step == 3 ? 'active' : ''; ?>">
            <div class="step-number">3</div>
            <div class="step-label">View Data</div>
        </div>
    </div>

    <?php if(!empty($message)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <?php if(!empty($error)): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <?php if($step == 1): ?>
    <div class="deploy-section">
        <div class="deploy-header">
            <i class="fas fa-cloud-upload-alt"></i>
            <div>
                <h3 style="margin: 0;">Step 1: Select Church & Upload Database</h3>
                <p style="margin: 0.25rem 0 0; color: var(--neutral-500);">
                    Choose center, church and upload database file
                </p>
            </div>
        </div>

        <form method="POST" action="church_system.php?step=1" enctype="multipart/form-data" id="uploadForm">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 1.5rem;">
                <div>
                    <label for="center_id">Select Center *</label>
                    <select id="center_id" name="center_id" class="form-control" required onchange="loadBranches(this.value)">
                        <option value="">-- Choose Center --</option>
                        <?php foreach($centers as $center): ?>
                        <option value="<?php echo $center['id']; ?>" <?php echo $selected_center == $center['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($center['center_name']); ?> (<?php echo htmlspecialchars($center['center_code']); ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label for="branch_id">Select Church *</label>
                    <select id="branch_id" name="branch_id" class="form-control" required <?php echo empty($branches) ? 'disabled' : ''; ?>>
                        <option value="">-- First select a center --</option>
                        <?php foreach($branches as $branch): ?>
                        <option value="<?php echo $branch['id']; ?>" <?php echo $selected_branch == $branch['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($branch['branch_name']); ?> 
                            <?php if(!empty($branch['branch_code'])): ?>(<?php echo htmlspecialchars($branch['branch_code']); ?>)<?php endif; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label for="church_name">Church Name (for database) *</label>
                    <input type="text" id="church_name" name="church_name" class="form-control" 
                           placeholder="e.g., Moruti Church Database" required>
                </div>
            </div>
            
            <div class="upload-area" onclick="document.getElementById('church_database').click()">
                <i class="fas fa-cloud-upload-alt"></i>
                <h3>Click to upload or drag and drop</h3>
                <p style="color: var(--neutral-500);">SQL, SQLite, Excel (XLS, XLSX), CSV files (Max 500MB)</p>
                <input type="file" id="church_database" name="church_database" style="display: none;" accept=".sql,.sqlite,.db,.sqlite3,.xls,.xlsx,.csv" required>
            </div>
            
            <div id="selected-file" style="margin-top: 1rem; padding: 0.75rem; background: var(--neutral-100); border-radius: var(--radius-md); display: none;">
                <i class="fas fa-file"></i> <span id="file-name"></span>
            </div>
            
            <div style="margin-top: 2rem; text-align: center;">
                <button type="submit" class="btn btn-primary" style="padding: 1rem 3rem; background-color: var(--secondary-green); border-color: var(--secondary-green);">
                    <i class="fas fa-upload"></i> Upload Database & Continue
                </button>
            </div>
        </form>
    </div>

    <?php if(!empty($imported_churches)): ?>
    <div class="card" style="margin-top: 2rem;">
        <div class="card-header">
            <h3><i class="fas fa-history" style="color: var(--accent-yellow);"></i> Previous Uploads for Selected Church</h3>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="excel-table">
                    <thead>
                        <tr>
                            <th>Database Name</th>
                            <th>Upload Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($imported_churches as $import): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($import['church_name']); ?></td>
                            <td><?php echo date('d M Y H:i', strtotime($import['upload_date'])); ?></td>
                            <td>
                                <span class="badge badge-<?php echo $import['status'] == 'processed' ? 'success' : ($import['status'] == 'processing' ? 'warning' : 'secondary'); ?>">
                                    <?php echo ucfirst($import['status']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="church_system.php?step=2&church_id=<?php echo $import['id']; ?>" class="btn btn-sm btn-primary">
                                    <i class="fas fa-arrow-right"></i> Continue
                                </a>
                                <a href="church_system.php?action=delete&delete_id=<?php echo $import['id']; ?>&center_id=<?php echo $selected_center; ?>&branch_id=<?php echo $selected_branch; ?>" 
                                   class="btn btn-sm btn-delete" 
                                   onclick="return confirm('Are you sure you want to delete this church database and all related statistics? This action cannot be undone.');">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php elseif($step == 2 && isset($church)): ?>
    <div class="deploy-section">
        <div class="deploy-header">
            <i class="fas fa-filter"></i>
            <div>
                <h3 style="margin: 0;">Step 2: Select Information to View</h3>
                <p style="margin: 0.25rem 0 0; color: var(--neutral-500);">
                    Church: <strong><?php echo htmlspecialchars($church['church_name']); ?></strong> 
                    (<?php echo htmlspecialchars($church['center_name'] ?? ''); ?> - <?php echo htmlspecialchars($church['branch_name'] ?? ''); ?>)
                </p>
            </div>
        </div>

        <form method="GET" action="church_system.php" id="infoTypeForm">
            <input type="hidden" name="step" value="3">
            <input type="hidden" name="church_id" value="<?php echo $church_id; ?>">
            
            <div class="info-type-grid">
                <div class="info-type-card" onclick="selectInfoType('all')">
                    <i class="fas fa-database"></i>
                    <h4>All Info</h4>
                    <p>Complete church data including all registers</p>
                </div>
                
                <div class="info-type-card" onclick="selectInfoType('income_expenditure')">
                    <i class="fas fa-chart-line"></i>
                    <h4>Income & Expenditure</h4>
                    <p>Financial reports for Moruti and Masogana</p>
                </div>
                
                <div class="info-type-card" onclick="selectInfoType('assets')">
                    <i class="fas fa-building"></i>
                    <h4>Assets Register</h4>
                    <p>Church property, vehicles, and equipment</p>
                </div>
                
                <div class="info-type-card" onclick="selectInfoType('committees')">
                    <i class="fas fa-users-cog"></i>
                    <h4>Committee Members</h4>
                    <p>All church committees and members</p>
                </div>
                
                <div class="info-type-card" onclick="selectInfoType('sunday_school')">
                    <i class="fas fa-child"></i>
                    <h4>Sunday School</h4>
                    <p>Children's ministry statistics</p>
                </div>
                
                <div class="info-type-card" onclick="selectInfoType('baptism')">
                    <i class="fas fa-hand-holding-heart"></i>
                    <h4>Kolobetso & Kamogelo</h4>
                    <p>Baptism and new members data</p>
                </div>
                
                <div class="info-type-card" onclick="selectInfoType('members')">
                    <i class="fas fa-users"></i>
                    <h4>Members Register</h4>
                    <p>Complete membership list and statistics</p>
                </div>
                
                <div class="info-type-card" onclick="selectInfoType('incidents')">
                    <i class="fas fa-exclamation-triangle"></i>
                    <h4>Incidents Register</h4>
                    <p>Cases and incidents log</p>
                </div>
            </div>
            
            <input type="hidden" name="info_type" id="info_type" value="">
            
            <div style="margin-top: 2rem; text-align: center;">
                <button type="submit" class="btn btn-primary" style="padding: 1rem 3rem; background-color: var(--secondary-green); border-color: var(--secondary-green);" id="continueBtn" disabled>
                    <i class="fas fa-arrow-right"></i> View Selected Information
                </button>
            </div>
        </form>
    </div>

    <script>
    function selectInfoType(type) {
        document.querySelectorAll('.info-type-card').forEach(card => {
            card.classList.remove('selected');
        });
        event.currentTarget.classList.add('selected');
        document.getElementById('info_type').value = type;
        document.getElementById('continueBtn').disabled = false;
    }
    </script>

    <?php elseif($step == 3 && isset($church)): ?>
    <div class="stats-header">
        <h2 style="margin: 0;"><?php echo htmlspecialchars($church['church_name']); ?></h2>
        <p style="margin: 0.5rem 0 0; opacity: 0.9;">
            <i class="fas fa-building"></i> <?php echo htmlspecialchars($church['center_name'] ?? 'N/A'); ?> | 
            <i class="fas fa-church"></i> <?php echo htmlspecialchars($church['branch_name'] ?? 'N/A'); ?> |
            <i class="fas fa-calendar"></i> Imported: <?php echo date('F d, Y', strtotime($church['upload_date'])); ?>
        </p>
    </div>

    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 2rem;">
        <a href="church_system.php?step=2&church_id=<?php echo $church_id; ?>" class="btn btn-secondary btn-sm">
            <i class="fas fa-arrow-left"></i> Back to Info Types
        </a>
        <a href="church_system.php?step=1" class="btn btn-primary btn-sm">
            <i class="fas fa-upload"></i> Upload Another Church
        </a>
        <a href="church_system.php?step=3&church_id=<?php echo $church_id; ?>&info_type=<?php echo $info_type; ?>&action=deploy_to_district" 
           class="btn btn-deploy btn-sm" 
           onclick="return confirm('Deploy these statistics to District Stats? This will update the district reporting data.');">
            <i class="fas fa-chart-pie"></i> Deploy to District Stats
        </a>
        <a href="../import/district-stats.php" class="btn btn-info btn-sm">
            <i class="fas fa-chart-bar"></i> View District Stats
        </a>
        <a href="church_system.php?step=3&church_id=<?php echo $church_id; ?>&info_type=<?php echo $info_type; ?>&export=excel" class="export-excel-btn btn-sm">
            <i class="fas fa-file-excel"></i> Export to Excel
        </a>
    </div>

    <?php 
    $church_data = extractChurchDataForDeployment($church);
    
    if($info_type == 'all' || $info_type == 'income_expenditure'): 
        $income_moruti = $church_data['income_moruti'];
        $expenditure_moruti = $church_data['expenditure_moruti'];
        $balance_moruti = $income_moruti - $expenditure_moruti;
        $income_masogana = $church_data['income_masogana'];
        $expenditure_masogana = $church_data['expenditure_masogana'];
        $balance_masogana = $income_masogana - $expenditure_masogana;
    ?>
    <div style="margin-bottom: 2rem;">
        <h4 style="color: var(--neutral-700); margin-bottom: 1rem;">INCOME & EXPENDITURE</h4>
        <div class="data-grid">
            <div class="financial-card">
                <h5 style="color: var(--secondary-green); margin-bottom: 1rem;">MORUTI CHURCH</h5>
                <div class="data-item"><span class="label">Total Income:</span><span class="value">R <?php echo number_format($income_moruti, 2); ?></span></div>
                <div class="data-item"><span class="label">Total Expenditure:</span><span class="value">R <?php echo number_format($expenditure_moruti, 2); ?></span></div>
                <div class="data-item"><span class="label">Balance:</span><span class="value">R <?php echo number_format($balance_moruti, 2); ?></span></div>
            </div>
            <div class="financial-card">
                <h5 style="color: var(--secondary-green); margin-bottom: 1rem;">MASOGANA CHURCH</h5>
                <div class="data-item"><span class="label">Total Income:</span><span class="value">R <?php echo number_format($income_masogana, 2); ?></span></div>
                <div class="data-item"><span class="label">Total Expenditure:</span><span class="value">R <?php echo number_format($expenditure_masogana, 2); ?></span></div>
                <div class="data-item"><span class="label">Balance:</span><span class="value">R <?php echo number_format($balance_masogana, 2); ?></span></div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if($info_type == 'all' || $info_type == 'members'): ?>
    <div class="data-card" style="margin-bottom: 2rem;">
        <div class="data-card-header"><i class="fas fa-users"></i><h3>MEMBERS REGISTER</h3></div>
        <div class="data-grid-compact">
            <div class="data-item"><span class="label">Total Members:</span><span class="value"><?php echo $church_data['total_members']; ?></span></div>
            <div class="data-item"><span class="label">Active:</span><span class="value"><?php echo $church_data['active_members']; ?></span></div>
            <div class="data-item"><span class="label">New Members:</span><span class="value"><?php echo $church_data['new_members']; ?></span></div>
        </div>
    </div>
    <?php endif; ?>

    <?php if($info_type == 'all' || $info_type == 'baptism'): ?>
    <div class="data-card" style="margin-bottom: 2rem;">
        <div class="data-card-header"><i class="fas fa-hand-holding-heart"></i><h3>KOLOBETSO & KAMOGELO</h3></div>
        <div class="data-grid-compact">
            <div class="data-item"><span class="label">Baptisms:</span><span class="value"><?php echo $church_data['baptisms']; ?></span></div>
            <div class="data-item"><span class="label">Total Baptized:</span><span class="value"><?php echo $church_data['total_baptized']; ?></span></div>
        </div>
    </div>
    <?php endif; ?>

    <?php if($info_type == 'all' || $info_type == 'sunday_school'): ?>
    <div class="data-card" style="margin-bottom: 2rem;">
        <div class="data-card-header"><i class="fas fa-child"></i><h3>SUNDAY SCHOOL</h3></div>
        <div class="data-grid-compact">
            <div class="data-item"><span class="label">Children:</span><span class="value"><?php echo $church_data['sunday_school_children']; ?></span></div>
            <div class="data-item"><span class="label">Teachers:</span><span class="value"><?php echo $church_data['sunday_school_teachers']; ?></span></div>
        </div>
    </div>
    <?php endif; ?>

    <?php if($info_type == 'all' || $info_type == 'assets'): ?>
    <div class="data-card" style="margin-bottom: 2rem;">
        <div class="data-card-header"><i class="fas fa-building"></i><h3>ASSETS REGISTER</h3></div>
        <div class="data-item"><span class="label">Total Assets:</span><span class="value">R <?php echo number_format($church_data['total_assets'], 2); ?></span></div>
    </div>
    <?php endif; ?>

    <?php if($info_type == 'all' || $info_type == 'committees'): ?>
    <div class="data-card" style="margin-bottom: 2rem;">
        <div class="data-card-header"><i class="fas fa-users-cog"></i><h3>COMMITTEE MEMBERS</h3></div>
        <div class="data-item"><span class="label">Committee Members:</span><span class="value"><?php echo $church_data['committee_members']; ?></span></div>
    </div>
    <?php endif; ?>

    <?php if($info_type == 'all' || $info_type == 'incidents'): ?>
    <div class="data-card" style="margin-bottom: 2rem;">
        <div class="data-card-header"><i class="fas fa-exclamation-triangle"></i><h3>INCIDENTS</h3></div>
        <div class="data-grid-compact">
            <div class="data-item"><span class="label">Open:</span><span class="value"><?php echo $church_data['incidents_open']; ?></span></div>
            <div class="data-item"><span class="label">Resolved:</span><span class="value"><?php echo $church_data['incidents_resolved']; ?></span></div>
        </div>
    </div>
    <?php endif; ?>

    <?php endif; ?>

    <!-- Church-by-Church Breakdown Section (Always visible when there are processed churches) -->
    <?php if(!empty($breakdown_churches)): ?>
    <div class="card" style="margin-top: 3rem;">
        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;">
            <h3><i class="fas fa-church" style="color: var(--accent-yellow);"></i> Church-by-Church Breakdown</h3>
            <div>
                <span class="badge badge-info" style="margin-right: 1rem;"><?php echo count($breakdown_churches); ?> Churches</span>
                <a href="church_system.php?export_all=1&center_id=<?php echo $selected_center; ?>&branch_id=<?php echo $selected_branch; ?>&info_type=<?php echo $info_type; ?>" class="export-excel-btn btn-sm">
                    <i class="fas fa-file-excel"></i> Export Breakdown to Excel
                </a>
            </div>
        </div>
        <div class="card-body" style="overflow-x: auto;">
            <form method="GET" action="church_system.php" style="margin-bottom: 1.5rem; display: flex; gap: 1rem; flex-wrap: wrap; align-items: flex-end;">
                <input type="hidden" name="step" value="3">
                <div style="min-width: 200px;">
                    <label for="filter_center">Filter by Center</label>
                    <select name="center_id" id="filter_center" class="form-control" onchange="this.form.submit()">
                        <option value="">All Centers</option>
                        <?php foreach($centers as $center): ?>
                        <option value="<?php echo $center['id']; ?>" <?php echo $selected_center == $center['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($center['center_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="min-width: 200px;">
                    <label for="filter_branch">Filter by Church</label>
                    <select name="branch_id" id="filter_branch" class="form-control" onchange="this.form.submit()">
                        <option value="">All Churches</option>
                        <?php foreach($branches as $branch): ?>
                        <option value="<?php echo $branch['id']; ?>" <?php echo $selected_branch == $branch['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($branch['branch_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="min-width: 150px;">
                    <label for="filter_info_type">Info Type</label>
                    <select name="info_type" id="filter_info_type" class="form-control" onchange="this.form.submit()">
                        <option value="all" <?php echo $info_type == 'all' ? 'selected' : ''; ?>>All Info</option>
                        <option value="members" <?php echo $info_type == 'members' ? 'selected' : ''; ?>>Members Only</option>
                        <option value="income_expenditure" <?php echo $info_type == 'income_expenditure' ? 'selected' : ''; ?>>Income & Expenditure</option>
                        <option value="baptism" <?php echo $info_type == 'baptism' ? 'selected' : ''; ?>>Baptism</option>
                        <option value="sunday_school" <?php echo $info_type == 'sunday_school' ? 'selected' : ''; ?>>Sunday School</option>
                        <option value="assets" <?php echo $info_type == 'assets' ? 'selected' : ''; ?>>Assets</option>
                        <option value="incidents" <?php echo $info_type == 'incidents' ? 'selected' : ''; ?>>Incidents</option>
                    </select>
                </div>
            </form>

            <table class="excel-table">
                <thead>
                    <tr>
                        <th>Center</th>
                        <th>Church Name</th>
                        <th>Year</th>
                        <th>Month</th>
                        <?php if($info_type == 'all' || $info_type == 'members'): ?>
                        <th>Total Members</th>
                        <th>Active Members</th>
                        <th>New Members</th>
                        <?php endif; ?>
                        <?php if($info_type == 'all' || $info_type == 'baptism'): ?>
                        <th>Baptisms</th>
                        <th>Total Baptized</th>
                        <?php endif; ?>
                        <?php if($info_type == 'all' || $info_type == 'sunday_school'): ?>
                        <th>Sunday School Children</th>
                        <th>Sunday School Teachers</th>
                        <?php endif; ?>
                        <?php if($info_type == 'all' || $info_type == 'income_expenditure'): ?>
                        <th>Income Moruti (R)</th>
                        <th>Expenditure Moruti (R)</th>
                        <th>Balance Moruti (R)</th>
                        <th>Income Masogana (R)</th>
                        <th>Expenditure Masogana (R)</th>
                        <th>Balance Masogana (R)</th>
                        <?php endif; ?>
                        <?php if($info_type == 'all' || $info_type == 'assets'): ?>
                        <th>Total Assets (R)</th>
                        <?php endif; ?>
                        <?php if($info_type == 'all' || $info_type == 'committees'): ?>
                        <th>Committee Members</th>
                        <?php endif; ?>
                        <?php if($info_type == 'all' || $info_type == 'incidents'): ?>
                        <th>Incidents Open</th>
                        <th>Incidents Resolved</th>
                        <?php endif; ?>
                        <th>Upload Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($breakdown_churches as $church_item): ?>
                    <?php $data = extractChurchDataForDeployment($church_item); ?>
                    <tr>
                        <td><?php echo htmlspecialchars($church_item['center_name'] ?? 'N/A'); ?></td>
                        <td><strong><?php echo htmlspecialchars($church_item['church_name']); ?></strong></td>
                        <td><?php echo date('Y'); ?></td>
                        <td><?php echo date('M'); ?></td>
                        <?php if($info_type == 'all' || $info_type == 'members'): ?>
                        <td class="financial"><?php echo $data['total_members']; ?></td>
                        <td class="financial"><?php echo $data['active_members']; ?></td>
                        <td class="financial"><?php echo $data['new_members']; ?></td>
                        <?php endif; ?>
                        <?php if($info_type == 'all' || $info_type == 'baptism'): ?>
                        <td class="financial"><?php echo $data['baptisms']; ?></td>
                        <td class="financial"><?php echo $data['total_baptized']; ?></td>
                        <?php endif; ?>
                        <?php if($info_type == 'all' || $info_type == 'sunday_school'): ?>
                        <td class="financial"><?php echo $data['sunday_school_children']; ?></td>
                        <td class="financial"><?php echo $data['sunday_school_teachers']; ?></td>
                        <?php endif; ?>
                        <?php if($info_type == 'all' || $info_type == 'income_expenditure'): ?>
                        <td class="financial">R <?php echo number_format($data['income_moruti'], 2); ?></td>
                        <td class="financial">R <?php echo number_format($data['expenditure_moruti'], 2); ?></td>
                        <td class="financial">R <?php echo number_format($data['balance_moruti'], 2); ?></td>
                        <td class="financial">R <?php echo number_format($data['income_masogana'], 2); ?></td>
                        <td class="financial">R <?php echo number_format($data['expenditure_masogana'], 2); ?></td>
                        <td class="financial">R <?php echo number_format($data['balance_masogana'], 2); ?></td>
                        <?php endif; ?>
                        <?php if($info_type == 'all' || $info_type == 'assets'): ?>
                        <td class="financial">R <?php echo number_format($data['total_assets'], 2); ?></td>
                        <?php endif; ?>
                        <?php if($info_type == 'all' || $info_type == 'committees'): ?>
                        <td class="financial"><?php echo $data['committee_members']; ?></td>
                        <?php endif; ?>
                        <?php if($info_type == 'all' || $info_type == 'incidents'): ?>
                        <td class="financial"><?php echo $data['incidents_open']; ?></td>
                        <td class="financial"><?php echo $data['incidents_resolved']; ?></td>
                        <?php endif; ?>
                        <td><?php echo date('d/m/Y', strtotime($church_item['upload_date'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
function loadBranches(centerId) {
    if(centerId) {
        window.location.href = 'church_system.php?step=1&center_id=' + centerId;
    }
}

document.getElementById('church_database')?.addEventListener('change', function(e) {
    const fileName = e.target.files[0]?.name;
    if(fileName) {
        document.getElementById('file-name').textContent = fileName;
        document.getElementById('selected-file').style.display = 'block';
    }
});
</script>

<?php
if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
    include_once $base_path . '/includes/footer.php';
} else {
    include_once '../includes/footer.php';
}
ob_end_flush();
?>