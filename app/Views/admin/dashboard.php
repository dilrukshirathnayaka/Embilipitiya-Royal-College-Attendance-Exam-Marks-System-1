<?php
$pageTitle = 'Admin Dashboard';
require_once __DIR__ . '/../layouts/header.php';
?>

<div class="row mb-4">
    <div class="col-md-12">
        <h2 class="font-weight-800 text-dark">Administrative Dashboard</h2>
        <p class="text-muted">General statistics, active registrations, and operational system oversight.</p>
    </div>
</div>

<!-- Statistics Cards Widgets -->
<div class="row mb-4">
    <!-- Active Students Widget -->
    <div class="col-lg-3 col-md-6 mb-4">
        <div class="widget-card bg-blue">
            <div class="widget-icon"><i class="fa-solid fa-graduation-cap"></i></div>
            <div class="small text-white-50 text-uppercase font-weight-700">Active Students</div>
            <div class="widget-number"><?= $stats['students'] ?></div>
            <a href="index.php?route=admin/students" class="text-white-50 text-decoration-none small">Manage Students <i class="fa-solid fa-arrow-right ms-1"></i></a>
        </div>
    </div>
    
    <!-- Active Teachers Widget -->
    <div class="col-lg-3 col-md-6 mb-4">
        <div class="widget-card bg-gold">
            <div class="widget-icon"><i class="fa-solid fa-chalkboard-user"></i></div>
            <div class="small text-white-50 text-uppercase font-weight-700">Active Teachers</div>
            <div class="widget-number"><?= $stats['teachers'] ?></div>
            <a href="index.php?route=admin/teachers" class="text-white-50 text-decoration-none small">Manage Teachers <i class="fa-solid fa-arrow-right ms-1"></i></a>
        </div>
    </div>
    
    <!-- Allocated Classes Widget -->
    <div class="col-lg-3 col-md-6 mb-4">
        <div class="widget-card bg-cyan">
            <div class="widget-icon"><i class="fa-solid fa-school"></i></div>
            <div class="small text-white-50 text-uppercase font-weight-700">Allocated Classes</div>
            <div class="widget-number"><?= $stats['classes'] ?></div>
            <a href="index.php?route=admin/classes" class="text-white-50 text-decoration-none small">Manage Classes <i class="fa-solid fa-arrow-right ms-1"></i></a>
        </div>
    </div>
    
    <!-- User Logins Widget -->
    <div class="col-lg-3 col-md-6 mb-4">
        <div class="widget-card bg-accent">
            <div class="widget-icon"><i class="fa-solid fa-user-lock"></i></div>
            <div class="small text-white-50 text-uppercase font-weight-700">User Accounts</div>
            <div class="widget-number"><?= $stats['users'] ?></div>
            <a href="index.php?route=admin/users" class="text-white-50 text-decoration-none small">Configure Users <i class="fa-solid fa-arrow-right ms-1"></i></a>
        </div>
    </div>
</div>

<div class="row mb-4">
    <!-- Today's Attendance Analytics -->
    <div class="col-lg-7 col-md-12 mb-4">
        <div class="premium-card h-100">
            <div class="premium-card-header d-flex justify-content-between align-items-center">
                <span class="card-title-lg"><i class="fa-solid fa-calendar-check text-primary me-2"></i>Today's Attendance Status</span>
                <span class="badge bg-light text-dark"><?= date('Y-m-d') ?></span>
            </div>
            
            <div class="row align-items-center">
                <div class="col-md-6 text-center">
                    <div style="max-height: 220px; position: relative;">
                        <canvas id="todayAttendanceChart" width="200" height="200"></canvas>
                    </div>
                </div>
                <div class="col-md-6">
                    <?php if ($todayAttendance['total'] > 0): ?>
                        <div class="mb-3">
                            <h5 class="m-0 font-weight-700 text-success">Present: <?= $todayAttendance['present'] ?></h5>
                            <small class="text-muted"><?= round(($todayAttendance['present'] / $todayAttendance['total']) * 100, 1) ?>% of recorded students</small>
                            <div class="progress mt-1" style="height: 6px;">
                                <div class="progress-bar bg-success" style="width: <?= ($todayAttendance['present'] / $todayAttendance['total']) * 100 ?>%"></div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <h5 class="m-0 font-weight-700 text-danger">Absent: <?= $todayAttendance['absent'] ?></h5>
                            <small class="text-muted"><?= round(($todayAttendance['absent'] / $todayAttendance['total']) * 100, 1) ?>% of recorded students</small>
                            <div class="progress mt-1" style="height: 6px;">
                                <div class="progress-bar bg-danger" style="width: <?= ($todayAttendance['absent'] / $todayAttendance['total']) * 100 ?>%"></div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <h5 class="m-0 font-weight-700 text-warning">Leave: <?= $todayAttendance['leave_count'] ?></h5>
                            <small class="text-muted"><?= round(($todayAttendance['leave_count'] / $todayAttendance['total']) * 100, 1) ?>% of recorded students</small>
                            <div class="progress mt-1" style="height: 6px;">
                                <div class="progress-bar bg-warning" style="width: <?= ($todayAttendance['leave_count'] / $todayAttendance['total']) * 100 ?>%"></div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fa-solid fa-clipboard-question text-muted fs-1 mb-2"></i>
                            <p class="text-muted mb-0">No attendance records submitted for today yet.</p>
                            <p class="small text-muted">Teachers will update registers during school hours.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Administrative Quick Actions -->
    <div class="col-lg-5 col-md-12 mb-4">
        <div class="premium-card h-100">
            <div class="premium-card-header">
                <span class="card-title-lg"><i class="fa-solid fa-gears text-primary me-2"></i>Quick Administrative Actions</span>
            </div>
            
            <div class="list-group list-group-flush gap-2">
                <a href="index.php?route=admin/students" class="list-group-item list-group-item-action border-0 rounded-3 py-3 px-4 d-flex align-items-center bg-light">
                    <i class="fa-solid fa-user-plus text-primary fs-4 me-3"></i>
                    <div>
                        <strong class="d-block">Register New Student</strong>
                        <span class="small text-muted">Create record and enroll in a class section</span>
                    </div>
                </a>
                <a href="index.php?route=admin/electives" class="list-group-item list-group-item-action border-0 rounded-3 py-3 px-4 d-flex align-items-center bg-light">
                    <i class="fa-solid fa-layer-group text-warning fs-4 me-3"></i>
                    <div>
                        <strong class="d-block">Assign Grades 10/11 Electives</strong>
                        <span class="small text-muted">Allocate optional subjects Groups 1, 2, and 3</span>
                    </div>
                </a>
                <a href="index.php?route=admin/backup" class="list-group-item list-group-item-action border-0 rounded-3 py-3 px-4 d-flex align-items-center bg-light">
                    <i class="fa-solid fa-circle-down text-success fs-4 me-3"></i>
                    <div>
                        <strong class="d-block">Export Database Backup</strong>
                        <span class="small text-muted">Download complete SQL data dump copy</span>
                    </div>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- System Audit Logs Section -->
<div class="row">
    <div class="col-md-12">
        <div class="premium-card">
            <div class="premium-card-header d-flex justify-content-between align-items-center">
                <span class="card-title-lg"><i class="fa-solid fa-clock-rotate-left text-primary me-2"></i>Recent System Activity Audit</span>
                <a href="index.php?route=admin/logs" class="btn btn-sm btn-outline-primary rounded-3 px-3">View All Logs <i class="fa-solid fa-angle-right ms-1"></i></a>
            </div>
            
            <div class="table-responsive">
                <table class="table custom-table table-hover">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>User</th>
                            <th>Action</th>
                            <th>Details</th>
                            <th>IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentLogs)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No activity logged in the system yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recentLogs as $log): ?>
                                <tr>
                                    <td><?= date('Y-m-d H:i:s', strtotime($log['created_at'])) ?></td>
                                    <td><strong class="text-dark"><?= htmlspecialchars($log['username'] ?? 'System') ?></strong></td>
                                    <td><span class="badge bg-secondary p-2 rounded-2"><?= htmlspecialchars($log['action']) ?></span></td>
                                    <td class="text-muted"><?= htmlspecialchars($log['details'] ?? '-') ?></td>
                                    <td><code class="small"><?= htmlspecialchars($log['ip_address'] ?? '127.0.0.1') ?></code></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Attendance Chart Rendering Script -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    const ctx = document.getElementById('todayAttendanceChart');
    if (ctx) {
        const present = <?= $todayAttendance['present'] ?? 0 ?>;
        const absent = <?= $todayAttendance['absent'] ?? 0 ?>;
        const leave = <?= $todayAttendance['leave_count'] ?? 0 ?>;
        
        if (present > 0 || absent > 0 || leave > 0) {
            new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['Present', 'Absent', 'Leave'],
                    datasets: [{
                        data: [present, absent, leave],
                        backgroundColor: ['#198754', '#dc3545', '#ffc107'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    cutout: '70%'
                }
            });
        }
    }
});
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
