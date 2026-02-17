<?php
// auth/login.php
session_start(); // Make sure session is started

require_once '../config/database.php';
require_once '../includes/auth.php';

// Redirect if already logged in
if(isset($_SESSION['user_id'])) {
    header("Location: ../modules/dashboard.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$error = '';
$success = '';

// Check for registration success
if(isset($_GET['registered'])) {
    $success = "Registration successful! Please login with your credentials.";
}

// Handle login form submission
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    if(empty($username) || empty($password)) {
        $error = "Please enter both username and password.";
    } else {
        try {
            // Check if connection exists
            if(!$db) {
                $error = "Database connection failed. Please try again later.";
            } else {
                // First check if user exists
                $query = "SELECT * FROM users WHERE username = :username AND status = 'active'";
                $stmt = $db->prepare($query);
                $stmt->execute([':username' => $username]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if($user) {
                    // Verify password
                    if(password_verify($password, $user['password'])) {
                        // Set session variables
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['username'] = $user['username'];
                        $_SESSION['full_name'] = $user['full_name'];
                        $_SESSION['email'] = $user['email'] ?? '';
                        $_SESSION['role'] = $user['role'];
                        
                        // Update last login
                        $update = "UPDATE users SET last_login = NOW() WHERE id = :id";
                        $update_stmt = $db->prepare($update);
                        $update_stmt->execute([':id' => $user['id']]);
                        
                        // Set remember me cookie
                        if($remember) {
                            $token = bin2hex(random_bytes(32));
                            $expires = time() + (30 * 24 * 60 * 60); // 30 days
                            
                            setcookie('remember_token', $token, $expires, '/', '', false, true);
                            
                            // Store token in database
                            $token_query = "UPDATE users SET remember_token = :token, token_expires = :expires WHERE id = :id";
                            $token_stmt = $db->prepare($token_query);
                            $token_stmt->execute([
                                ':token' => password_hash($token, PASSWORD_DEFAULT),
                                ':expires' => date('Y-m-d H:i:s', $expires),
                                ':id' => $user['id']
                            ]);
                        }
                        
                        // Redirect to dashboard
                        header("Location: ../modules/dashboard.php?welcome=1");
                        exit();
                    } else {
                        $error = "Invalid password. Please try again.";
                    }
                } else {
                    $error = "Username not found or account is inactive.";
                }
            }
        } catch(PDOException $e) {
            error_log("Login error: " . $e->getMessage());
            $error = "An error occurred. Please try again later.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Church Management System - Login</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        }

        :root {
            --primary-blue: #2563eb;
            --primary-blue-light: #3b82f6;
            --primary-blue-dark: #1d4ed8;
            --secondary-green: #10b981;
            --secondary-green-light: #34d399;
            --secondary-green-dark: #059669;
            --accent-yellow: #f59e0b;
            --accent-yellow-light: #fbbf24;
            --accent-yellow-dark: #d97706;
            --neutral-50: #f8fafc;
            --neutral-100: #f1f5f9;
            --neutral-200: #e2e8f0;
            --neutral-300: #cbd5e1;
            --neutral-400: #94a3b8;
            --neutral-500: #64748b;
            --neutral-600: #475569;
            --neutral-700: #334155;
            --neutral-800: #1e293b;
            --neutral-900: #0f172a;
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1);
            --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.1);
            --radius-lg: 0.75rem;
            --radius-xl: 1rem;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            position: relative;
            overflow: hidden;
        }

        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" opacity="0.1"><path fill="white" d="M50 15L71.65 35H28.35L50 15zM50 85L28.35 65H71.65L50 85zM85 50L65 71.65V28.35L85 50zM15 50L35 28.35V71.65L15 50z"/></svg>');
            background-size: 100px 100px;
            background-position: center;
            animation: float 20s linear infinite;
        }

        @keyframes float {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .login-container {
            width: 100%;
            max-width: 1200px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            background: white;
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-xl);
            overflow: hidden;
            position: relative;
            z-index: 10;
            animation: slideIn 0.5s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .login-left {
            background: linear-gradient(135deg, var(--neutral-800), var(--neutral-900));
            padding: 3rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        .login-left::before {
            content: '⛪';
            position: absolute;
            bottom: -50px;
            right: -50px;
            font-size: 300px;
            opacity: 0.03;
            color: white;
            transform: rotate(-10deg);
        }

        .login-left h1 {
            color: white;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            position: relative;
            z-index: 2;
        }

        .login-left h1 span {
            background: linear-gradient(135deg, var(--accent-yellow-light), var(--secondary-green-light));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .login-left p {
            color: var(--neutral-300);
            font-size: 1.125rem;
            line-height: 1.6;
            margin-bottom: 2rem;
            position: relative;
            z-index: 2;
        }

        .features {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            position: relative;
            z-index: 2;
        }

        .feature-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            color: var(--neutral-200);
        }

        .feature-item i {
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            padding: 0.5rem;
            font-size: 0.875rem;
        }

        .feature-item i.fa-check-circle { color: var(--secondary-green-light); }
        .feature-item i.fa-church { color: var(--primary-blue-light); }
        .feature-item i.fa-shield-alt { color: var(--accent-yellow-light); }

        .login-right {
            padding: 3rem;
            background: white;
        }

        .login-header {
            margin-bottom: 2rem;
            text-align: center;
        }

        .login-header h2 {
            font-size: 2rem;
            font-weight: 700;
            color: var(--neutral-800);
            margin-bottom: 0.5rem;
        }

        .login-header p {
            color: var(--neutral-500);
        }

        .alert {
            padding: 1rem;
            border-radius: var(--radius-lg);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            animation: shake 0.5s ease;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        .alert-error {
            background: linear-gradient(135deg, #fee2e2, #fecaca);
            color: #991b1b;
            border: 1px solid #fca5a5;
        }

        .alert-success {
            background: linear-gradient(135deg, #d1fae5, #a7f3d0);
            color: #065f46;
            border: 1px solid #6ee7b7;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--neutral-700);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .input-group {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-group i {
            position: absolute;
            left: 1rem;
            color: var(--neutral-400);
            font-size: 1.125rem;
        }

        .form-control {
            width: 100%;
            padding: 0.875rem 1rem 0.875rem 2.75rem;
            font-size: 1rem;
            border: 2px solid var(--neutral-200);
            border-radius: var(--radius-lg);
            transition: all 0.2s ease;
            background: var(--neutral-50);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-blue);
            background: white;
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1);
        }

        .form-control:hover {
            border-color: var(--neutral-300);
        }

        .password-toggle {
            position: absolute;
            right: 1rem;
            color: var(--neutral-400);
            cursor: pointer;
            transition: color 0.2s ease;
        }

        .password-toggle:hover {
            color: var(--primary-blue);
        }

        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--neutral-600);
            cursor: pointer;
        }

        .remember-me input[type="checkbox"] {
            width: 1.125rem;
            height: 1.125rem;
            accent-color: var(--primary-blue);
            border-radius: 4px;
            cursor: pointer;
        }

        .forgot-password {
            color: var(--primary-blue);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.2s ease;
        }

        .forgot-password:hover {
            color: var(--primary-blue-dark);
            text-decoration: underline;
        }

        .btn-login {
            width: 100%;
            padding: 1rem;
            background: linear-gradient(135deg, var(--primary-blue), var(--primary-blue-dark));
            color: white;
            border: none;
            border-radius: var(--radius-lg);
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
            background: linear-gradient(135deg, var(--primary-blue-dark), var(--primary-blue));
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .register-link {
            text-align: center;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--neutral-200);
            color: var(--neutral-600);
        }

        .register-link a {
            color: var(--secondary-green);
            font-weight: 600;
            text-decoration: none;
            transition: color 0.2s ease;
        }

        .register-link a:hover {
            color: var(--secondary-green-dark);
            text-decoration: underline;
        }

        .demo-credentials {
            margin-top: 2rem;
            padding: 1.5rem;
            background: var(--neutral-100);
            border-radius: var(--radius-lg);
            border: 1px dashed var(--neutral-300);
        }

        .demo-credentials h4 {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--neutral-700);
            margin-bottom: 1rem;
        }

        .demo-credentials p {
            color: var(--neutral-600);
            margin-bottom: 0.5rem;
            font-size: 0.875rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .demo-credentials code {
            background: var(--neutral-800);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.875rem;
            font-family: monospace;
        }

        .demo-credentials .admin-code {
            background: var(--primary-blue);
        }

        .demo-credentials .manager-code {
            background: var(--secondary-green);
        }

        @media (max-width: 768px) {
            .login-container {
                grid-template-columns: 1fr;
            }
            
            .login-left {
                display: none;
            }
            
            .login-right {
                padding: 2rem;
            }
        }

        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <!-- Left Panel - Branding -->
        <div class="login-left">
            <h1>District <span>Church</span><br>Management System</h1>
            <p>Complete solution for managing your church districts, centers, branches, and member information efficiently.</p>
            
            <div class="features">
                <div class="feature-item">
                    <i class="fas fa-check-circle"></i>
                    <span>Centralized member database</span>
                </div>
                <div class="feature-item">
                    <i class="fas fa-church"></i>
                    <span>Multi-level hierarchy management</span>
                </div>
                <div class="feature-item">
                    <i class="fas fa-shield-alt"></i>
                    <span>Role-based access control</span>
                </div>
                <div class="feature-item">
                    <i class="fas fa-chart-line"></i>
                    <span>Comprehensive reporting</span>
                </div>
            </div>
        </div>
        
        <!-- Right Panel - Login Form -->
        <div class="login-right">
            <div class="login-header">
                <h2>Welcome Back</h2>
                <p>Please login to your account</p>
            </div>
            
            <?php if($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" id="loginForm">
                <div class="form-group">
                    <label for="username">
                        <i class="fas fa-user"></i> Username
                    </label>
                    <div class="input-group">
                        <i class="fas fa-user"></i>
                        <input type="text" id="username" name="username" class="form-control" 
                               placeholder="Enter your username" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required autofocus>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="password">
                        <i class="fas fa-lock"></i> Password
                    </label>
                    <div class="input-group">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="password" name="password" class="form-control" 
                               placeholder="Enter your password" required>
                        <i class="fas fa-eye password-toggle" onclick="togglePassword()"></i>
                    </div>
                </div>
                
                <div class="form-options">
                    <label class="remember-me">
                        <input type="checkbox" name="remember" value="1">
                        <span>Remember me</span>
                    </label>
                    <a href="forgot_password.php" class="forgot-password">Forgot Password?</a>
                </div>
                
                <button type="submit" class="btn-login" id="loginBtn">
                    <span id="btnText">Login</span>
                    <span id="btnLoader" style="display: none;" class="loading"></span>
                </button>
            </form>
            
            <div class="register-link">
                Don't have an account? <a href="register.php">Contact Administrator</a>
            </div>
            
            <!-- Demo Credentials -->
            <div class="demo-credentials">
                <h4>
                    <i class="fas fa-info-circle" style="color: var(--accent-yellow);"></i>
                    Demo Credentials
                </h4>
                <p>
                    <i class="fas fa-user-shield" style="color: var(--primary-blue);"></i>
                    Admin: <code class="admin-code">admin</code> / <code class="admin-code">admin123</code>
                </p>
                <p>
                    <i class="fas fa-user-tie" style="color: var(--secondary-green);"></i>
                    Manager: <code class="manager-code">manager</code> / <code class="manager-code">manager123</code>
                </p>
                <p style="color: var(--neutral-500); font-size: 0.75rem; margin-top: 0.5rem;">
                    <i class="fas fa-exclamation-triangle" style="color: var(--accent-yellow);"></i>
                    For demonstration only - Change credentials in production
                </p>
            </div>
        </div>
    </div>
    
    <script>
        // Toggle password visibility
        function togglePassword() {
            const password = document.getElementById('password');
            const toggle = document.querySelector('.password-toggle');
            
            if(password.type === 'password') {
                password.type = 'text';
                toggle.classList.remove('fa-eye');
                toggle.classList.add('fa-eye-slash');
            } else {
                password.type = 'password';
                toggle.classList.remove('fa-eye-slash');
                toggle.classList.add('fa-eye');
            }
        }
        
        // Form submission loading state
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const btn = document.getElementById('loginBtn');
            const btnText = document.getElementById('btnText');
            const btnLoader = document.getElementById('btnLoader');
            
            btn.disabled = true;
            btnText.style.display = 'none';
            btnLoader.style.display = 'inline-block';
        });
    </script>
</body>
</html>