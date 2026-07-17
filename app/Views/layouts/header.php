<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? $pageTitle . ' - ' : '' ?><?= APP_NAME ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Custom Style Sheet -->
    <link href="css/style.css" rel="stylesheet">
</head>
<body>

<?php if (isLoggedIn()): ?>
<div class="app-wrapper">
    <!-- Sidebar Navigation -->
    <div class="sidebar no-print">
        <div class="sidebar-header">
            <!-- Royal SVG Crest Emblem -->
            <svg class="sidebar-logo" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
                <polygon points="50,5 90,25 90,65 50,95 10,65 10,25" fill="#0d2b45" stroke="#d4af37" stroke-width="4"/>
                <path d="M50,15 L78,32 L78,60 L50,82 L22,60 L22,32 Z" fill="#d4af37" opacity="0.85"/>
                <text x="50" y="55" font-family="'Outfit', sans-serif" font-weight="900" font-size="26" fill="#0d2b45" text-anchor="middle">ERC</text>
                <path d="M30,73 L50,85 L70,73" fill="none" stroke="#d4af37" stroke-width="3"/>
            </svg>
            <div class="sidebar-title">Embilipitiya Royal College</div>
            <div class="small text-white-50">Student Management System</div>
        </div>
        
        <ul class="sidebar-menu">
            <?php if ($_SESSION['role'] === 'admin'): ?>
                <!-- Admin Menu -->
                <li class="menu-item <?= ($route === 'admin/dashboard') ? 'active' : '' ?>">
                    <a href="index.php?route=admin/dashboard"><i class="fa-solid fa-chart-pie"></i>Dashboard</a>
                </li>
                <li class="menu-item <?= (strpos($route, 'admin/teachers') === 0) ? 'active' : '' ?>">
                    <a href="index.php?route=admin/teachers"><i class="fa-solid fa-chalkboard-user"></i>Manage Teachers</a>
                </li>
                <li class="menu-item <?= (strpos($route, 'admin/students') === 0) ? 'active' : '' ?>">
                    <a href="index.php?route=admin/students"><i class="fa-solid fa-graduation-cap"></i>Manage Students</a>
                </li>
                <li class="menu-item <?= (strpos($route, 'admin/classes') === 0) ? 'active' : '' ?>">
                    <a href="index.php?route=admin/classes"><i class="fa-solid fa-school"></i>Manage Classes</a>
                </li>
                <li class="menu-item <?= (strpos($route, 'admin/subjects') === 0) ? 'active' : '' ?>">
                    <a href="index.php?route=admin/subjects"><i class="fa-solid fa-book-open"></i>Manage Subjects</a>
                </li>
                <li class="menu-item <?= (strpos($route, 'admin/electives') === 0) ? 'active' : '' ?>">
                    <a href="index.php?route=admin/electives"><i class="fa-solid fa-layer-group"></i>Assign Electives</a>
                </li>
                <li class="menu-item <?= (strpos($route, 'admin/users') === 0) ? 'active' : '' ?>">
                    <a href="index.php?route=admin/users"><i class="fa-solid fa-user-gear"></i>User Accounts</a>
                </li>
                <li class="menu-item <?= (strpos($route, 'admin/logs') === 0) ? 'active' : '' ?>">
                    <a href="index.php?route=admin/logs"><i class="fa-solid fa-list-check"></i>Activity Logs</a>
                </li>

                <li class="menu-item <?= (strpos($route, 'admin/backup') === 0) ? 'active' : '' ?>">
                    <a href="index.php?route=admin/backup"><i class="fa-solid fa-database"></i>Backup & Restore</a>
                </li>
            <?php else: ?>
                <!-- Teacher Menu -->
                <li class="menu-item <?= ($route === 'teacher/dashboard') ? 'active' : '' ?>">
                    <a href="index.php?route=teacher/dashboard"><i class="fa-solid fa-chart-line"></i>Teacher Dashboard</a>
                </li>
                <li class="menu-item <?= (strpos($route, 'teacher/attendance') === 0) ? 'active' : '' ?>">
                    <a href="index.php?route=teacher/attendance"><i class="fa-solid fa-calendar-check"></i>Mark Attendance</a>
                </li>
                <li class="menu-item <?= ($route === 'teacher/marks' || $route === 'teacher/marks/save') ? 'active' : '' ?>">
                    <a href="index.php?route=teacher/marks"><i class="fa-solid fa-file-signature"></i>Enter Exam Marks</a>
                </li>
                <li class="menu-item <?= ($route === 'teacher/practicals' || $route === 'teacher/practicals/save') ? 'active' : '' ?>">
                    <a href="index.php?route=teacher/practicals"><i class="fa-solid fa-palette"></i>Practical Evaluations</a>
                </li>
                <li class="menu-item <?= (strpos($route, 'teacher/reports') === 0) ? 'active' : '' ?>">
                    <a href="index.php?route=teacher/reports"><i class="fa-solid fa-file-invoice"></i>Report Cards</a>
                </li>
            <?php endif; ?>
            <li class="menu-item mt-auto">
                <a href="index.php?route=auth/logout" class="text-danger"><i class="fa-solid fa-right-from-bracket"></i>Log Out</a>
            </li>
        </ul>
    </div>

    <!-- Main Content Area Wrapper -->
    <div class="main-content">
        <!-- Top Navbar Header bar -->
        <div class="top-navbar d-flex justify-content-between align-items-center no-print">
            <div>
                <h4 class="m-0 font-weight-700 text-dark"><i class="fa-solid fa-circle-user text-primary me-2"></i>Hello, <?= htmlspecialchars($_SESSION['display_name']) ?></h4>
                <?php
                $headerClassModel = new ClassModel();
                $headerActiveYear = $headerClassModel->getActiveAcademicYear();
                $headerActiveYearName = $headerActiveYear ? $headerActiveYear['year'] : 'Not Set';
                ?>
                <small class="text-muted">Logged in as <?= ucfirst($_SESSION['role']) ?> | Academic Year: <?= htmlspecialchars($headerActiveYearName) ?></small>
            </div>
            <div class="text-end">
                <span class="badge bg-dark p-2 fs-6"><i class="fa-solid fa-calendar-days me-2 text-warning"></i><?= date('D, F d, Y') ?></span>
            </div>
        </div>

        <!-- Notification container -->
        <div class="no-print">
            <?php foreach (['danger', 'success', 'warning', 'info'] as $type): ?>
                <?php if (hasFlash($type)): ?>
                    <div class="alert alert-<?= $type ?> alert-dismissible fade show border-0 rounded-3 shadow-sm mb-4" role="alert">
                        <i class="fa-solid <?= $type === 'success' ? 'fa-circle-check' : ($type === 'danger' ? 'fa-triangle-exclamation' : 'fa-circle-info') ?> me-2"></i>
                        <?= getFlash($type) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
<?php endif; ?>
