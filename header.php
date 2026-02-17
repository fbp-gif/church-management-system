<?php
// includes/header.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>District Church Management System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        }

        :root {
            --primary-green: #059669;
            --primary-green-light: #10b981;
            --primary-green-dark: #047857;
            --accent-yellow: #f59e0b;
            --accent-yellow-light: #fbbf24;
            --accent-yellow-dark: #d97706;
            --secondary-blue: #2563eb;
            --secondary-blue-light: #3b82f6;
            --secondary-blue-dark: #1d4ed8;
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
            --success: #10b981;
            --warning: #f59e0b;
            --error: #ef4444;
            --info: #3b82f6;
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1);
            --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.1);
            --radius-sm: 0.375rem;
            --radius-md: 0.5rem;
            --radius-lg: 0.75rem;
            --radius-xl: 1rem;
        }

        body {
            background: linear-gradient(135deg, #f0fdf4 0%, #fefce8 100%);
            color: var(--neutral-800);
            line-height: 1.6;
            min-height: 100vh;
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar Styles - Green Dominant */
        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, var(--primary-green-dark) 0%, #065f46 100%);
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: var(--shadow-xl);
            z-index: 50;
        }

        .sidebar-header {
            padding: 2rem 1.5rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-header h2 {
            font-size: 1.5rem;
            font-weight: 700;
            background: linear-gradient(135deg, #fef9c3, #fde047);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.25rem;
            letter-spacing: -0.5px;
        }

        .sidebar-header p {
            color: #bbf7d0;
            font-size: 0.875rem;
        }

        .nav {
            padding: 1.5rem 1rem;
        }

        .nav-item {
            display: flex;
            align-items: center;
            padding: 0.875rem 1.25rem;
            color: #dcfce7;
            text-decoration: none;
            border-radius: var(--radius-lg);
            margin-bottom: 0.5rem;
            transition: all 0.2s ease;
            font-weight: 500;
        }

        .nav-item:hover {
            background: rgba(251, 191, 36, 0.2);
            color: #fef9c3;
            transform: translateX(5px);
        }

        .nav-item.active {
            background: linear-gradient(135deg, var(--accent-yellow), var(--accent-yellow-dark));
            color: #064e3b;
            box-shadow: var(--shadow-lg);
            font-weight: 600;
        }

        .nav-item i {
            margin-right: 1rem;
            font-size: 1.25rem;
            color: #fef9c3;
        }

        .nav-item.active i {
            color: #064e3b;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 2rem;
            transition: all 0.3s ease;
            background: #fcf9e9;
        }

        /* Page Header */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding: 1.5rem 2rem;
            background: white;
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-sm);
            border: 1px solid #fde68a;
            border-left: 6px solid var(--primary-green);
        }

        .page-header h1 {
            font-size: 1.875rem;
            font-weight: 700;
            background: linear-gradient(135deg, #065f46, #059669);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin: 0;
            letter-spacing: -0.5px;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: var(--radius-xl);
            padding: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            border: 1px solid #bbf7d0;
            transition: all 0.3s ease;
            box-shadow: var(--shadow-sm);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-xl);
            border-color: var(--accent-yellow);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: var(--radius-lg);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.75rem;
        }

        .stat-icon.green {
            background: linear-gradient(135deg, var(--primary-green-light), var(--primary-green-dark));
            color: white;
        }

        .stat-icon.yellow {
            background: linear-gradient(135deg, var(--accent-yellow-light), var(--accent-yellow-dark));
            color: white;
        }

        .stat-icon.blue {
            background: linear-gradient(135deg, var(--secondary-blue-light), var(--secondary-blue-dark));
            color: white;
        }

        .stat-details h3 {
            font-size: 0.875rem;
            color: var(--neutral-500);
            margin-bottom: 0.25rem;
            font-weight: 500;
        }

        .stat-number {
            font-size: 1.875rem;
            font-weight: 700;
            color: #065f46;
            line-height: 1.2;
        }

        /* Cards */
        .card {
            background: white;
            border-radius: var(--radius-xl);
            margin-bottom: 2rem;
            border: 1px solid #fde68a;
            overflow: hidden;
            box-shadow: 0 4px 6px -1px rgba(5, 150, 105, 0.1);
            transition: all 0.3s ease;
        }

        .card:hover {
            box-shadow: 0 10px 15px -3px rgba(245, 158, 11, 0.2);
        }

        .card-header {
            padding: 1.25rem 1.5rem;
            background: linear-gradient(to right, #f0fdf4, #fefce8);
            border-bottom: 1px solid #fde68a;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-header h3 {
            font-size: 1.25rem;
            font-weight: 600;
            color: #065f46;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .card-body {
            padding: 1.5rem;
        }

        /* Buttons - Green and Yellow Dominant */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.625rem 1.25rem;
            font-size: 0.875rem;
            font-weight: 600;
            border-radius: var(--radius-lg);
            border: none;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
            gap: 0.5rem;
            box-shadow: var(--shadow-sm);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-green-dark));
            color: white;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, var(--primary-green-dark), #064e3b);
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .btn-success {
            background: linear-gradient(135deg, var(--primary-green-light), var(--primary-green));
            color: white;
        }

        .btn-warning {
            background: linear-gradient(135deg, var(--accent-yellow), var(--accent-yellow-dark));
            color: #064e3b;
        }

        .btn-danger {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
        }

        .btn-info {
            background: linear-gradient(135deg, var(--secondary-blue), var(--secondary-blue-dark));
            color: white;
        }

        .btn-secondary {
            background: white;
            color: #065f46;
            border: 2px solid #bbf7d0;
        }

        .btn-secondary:hover {
            background: #f0fdf4;
            border-color: var(--accent-yellow);
        }

        .btn-sm {
            padding: 0.375rem 0.75rem;
            font-size: 0.75rem;
        }

        /* Badges - Yellow and Green */
        .badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            font-size: 0.75rem;
            font-weight: 600;
            border-radius: 9999px;
            text-transform: uppercase;
            letter-spacing: 0.025em;
        }

        .badge-success {
            background: linear-gradient(135deg, #dcfce7, #bbf7d0);
            color: #065f46;
            border: 1px solid #86efac;
        }

        .badge-warning {
            background: linear-gradient(135deg, #fef9c3, #fde047);
            color: #854d0e;
            border: 1px solid #facc15;
        }

        .badge-info {
            background: linear-gradient(135deg, #dbeafe, #bfdbfe);
            color: #1e3a8a;
            border: 1px solid #93c5fd;
        }

        .badge-secondary {
            background: #e2e8f0;
            color: #475569;
        }

        /* Forms */
        .form-group {
            margin-bottom: 1.25rem;
        }

        .form-row {
            display: flex;
            gap: 1rem;
            margin-bottom: 0.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #065f46;
            font-size: 0.875rem;
        }

        .form-control {
            width: 100%;
            padding: 0.75rem 1rem;
            font-size: 0.875rem;
            border: 2px solid #bbf7d0;
            border-radius: var(--radius-lg);
            transition: all 0.2s ease;
            background: white;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--accent-yellow);
            box-shadow: 0 0 0 4px rgba(245, 158, 11, 0.1);
        }

        /* Alerts - Green and Yellow */
        .alert {
            padding: 1rem 1.5rem;
            border-radius: var(--radius-lg);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            border: 1px solid transparent;
            animation: slideIn 0.3s ease;
        }

        .alert-success {
            background: linear-gradient(135deg, #f0fdf4, #dcfce7);
            color: #065f46;
            border-color: #86efac;
        }

        .alert-error {
            background: linear-gradient(135deg, #fee2e2, #fecaca);
            color: #991b1b;
            border-color: #fca5a5;
        }

        .alert-warning {
            background: linear-gradient(135deg, #fef9c3, #fef08a);
            color: #854d0e;
            border-color: #fde047;
        }

        .alert-info {
            background: linear-gradient(135deg, #dbeafe, #bfdbfe);
            color: #1e40af;
            border-color: #93c5fd;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Tables */
        .table-responsive {
            overflow-x: auto;
            margin: 0 -1.5rem;
            padding: 0 1.5rem;
        }

        .table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 0.5rem;
        }

        .table thead th {
            background: #f0fdf4;
            padding: 1rem 1.25rem;
            font-weight: 600;
            color: #065f46;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.05em;
            border-bottom: 2px solid #fde047;
        }

        .table tbody tr {
            background: white;
            border-radius: var(--radius-lg);
            transition: all 0.2s ease;
            box-shadow: var(--shadow-sm);
        }

        .table tbody tr:hover {
            transform: scale(1.01);
            box-shadow: 0 10px 15px -3px rgba(245, 158, 11, 0.2);
            background: #fefce8;
        }

        .table tbody td {
            padding: 1.25rem;
            border-bottom: 1px solid #fde68a;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .form-row {
                flex-direction: column;
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">