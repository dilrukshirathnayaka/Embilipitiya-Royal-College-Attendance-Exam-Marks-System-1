<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Embilipitiya Royal College Management System</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Custom Style Sheet -->
    <link href="css/style.css" rel="stylesheet">
</head>
<body class="login-body">

<div class="toast-container-custom">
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

<div class="login-card">
    <div class="text-center mb-4">
        <!-- SVG Crest Logo -->
        <svg class="mb-3" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg" style="width: 90px; height: 90px;">
            <polygon points="50,5 90,25 90,65 50,95 10,65 10,25" fill="#0d2b45" stroke="#d4af37" stroke-width="4"/>
            <path d="M50,15 L78,32 L78,60 L50,82 L22,60 L22,32 Z" fill="#d4af37" opacity="0.9"/>
            <text x="50" y="55" font-family="'Outfit', sans-serif" font-weight="900" font-size="26" fill="#0d2b45" text-anchor="middle">ERC</text>
            <path d="M30,73 L50,85 L70,73" fill="none" stroke="#d4af37" stroke-width="3"/>
        </svg>
        <h4 class="font-weight-800 text-dark mb-1" style="font-size: 1.35rem; text-transform: uppercase; letter-spacing: 0.5px;">Embilipitiya Royal College</h4>
        <p class="text-muted small">Attendance & Marks Management System</p>
    </div>

    <!-- Separate Access Options for Admins and Teachers -->
    <ul class="nav nav-pills nav-justified mb-4 p-1 bg-light rounded-3 shadow-sm border" id="loginTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active font-weight-600 rounded-3 py-2 text-dark" id="admin-tab" type="button" onclick="setRole('admin')"><i class="fa-solid fa-user-shield me-2 text-danger"></i>Admin</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link font-weight-600 rounded-3 py-2 text-dark" id="teacher-tab" type="button" onclick="setRole('teacher')"><i class="fa-solid fa-chalkboard-user me-2 text-primary"></i>Teacher</button>
        </li>
    </ul>

    <form action="index.php?route=auth/login" method="POST">
        <input type="hidden" name="role" id="login-role" value="admin">
        
        <!-- Username input -->
        <div class="form-floating mb-3">
            <input type="text" class="form-control" id="usernameInput" name="username" placeholder="Username" required autofocus>
            <label for="usernameInput"><i class="fa-solid fa-user text-muted me-2"></i>Username</label>
        </div>

        <!-- Password input -->
        <div class="form-floating mb-4">
            <input type="password" class="form-control" id="passwordInput" name="password" placeholder="Password" required>
            <label for="passwordInput"><i class="fa-solid fa-lock text-muted me-2"></i>Password</label>
        </div>

        <!-- Submit Button -->
        <button type="submit" class="btn btn-primary w-100 py-3 fs-6 rounded-3 shadow">
            <i class="fa-solid fa-right-to-bracket me-2 text-warning"></i>Secure Login
        </button>
    </form>

    <script>
    function setRole(role) {
        document.getElementById('login-role').value = role;
        const adminBtn = document.getElementById('admin-tab');
        const teacherBtn = document.getElementById('teacher-tab');
        if (role === 'admin') {
            adminBtn.classList.add('active', 'btn-primary');
            adminBtn.style.color = '#fff';
            teacherBtn.classList.remove('active', 'btn-primary');
            teacherBtn.style.color = '';
        } else {
            teacherBtn.classList.add('active', 'btn-primary');
            teacherBtn.style.color = '#fff';
            adminBtn.classList.remove('active', 'btn-primary');
            adminBtn.style.color = '';
        }
    }
    document.addEventListener("DOMContentLoaded", function() {
        // Set initial color state
        setRole('admin');
    });
    </script>

    <div class="text-center mt-3 no-print">
        <a href="index.php?route=student/report" class="btn btn-outline-secondary w-100 py-3 fs-6 rounded-3">
            <i class="fa-solid fa-file-invoice me-2 text-primary"></i>Student Transcript Portal
        </a>
    </div>

    <div class="text-center mt-4">
        <p class="text-muted small mb-0">&copy; 2026 Embilipitiya Royal College.</p>
        <p class="text-muted small">All rights reserved.</p>
    </div>
</div>

<!-- Bootstrap 5 Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
