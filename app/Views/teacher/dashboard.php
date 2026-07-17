<?php
$pageTitle = 'Teacher Dashboard';
require_once __DIR__ . '/../layouts/header.php';
?>

<div class="row mb-4">
    <div class="col-md-12">
        <h2 class="font-weight-800 text-dark">Teacher Dashboard</h2>
        <p class="text-muted">Welcome, <strong><?= htmlspecialchars($teacher['full_name']) ?></strong>. Record student daily attendance registers, input term marks, and generate student performance reviews.</p>
    </div>
</div>

<!-- Teacher Stats Widgets -->
<div class="row mb-4">
    <!-- Supervised Classes -->
    <div class="col-md-4 mb-4">
        <div class="widget-card bg-blue">
            <div class="widget-icon"><i class="fa-solid fa-chalkboard-user"></i></div>
            <div class="small text-white-50 text-uppercase font-weight-700">Assigned Classes</div>
            <div class="widget-number"><?= count($classes) ?></div>
            <p class="text-white-50 small mb-0">Class teacher or subject teacher classes</p>
        </div>
    </div>

    <!-- Active Student Count -->
    <div class="col-md-4 mb-4">
        <div class="widget-card bg-gold">
            <div class="widget-icon"><i class="fa-solid fa-user-graduate"></i></div>
            <div class="small text-white-50 text-uppercase font-weight-700">Active Students Under Supervision</div>
            <div class="widget-number"><?= $studentCount ?></div>
            <p class="text-white-50 small mb-0">Total students in assigned classes</p>
        </div>
    </div>

    <!-- Class Teacher Status Widget -->
    <div class="col-md-4 mb-4">
        <div class="widget-card bg-cyan">
            <div class="widget-icon"><i class="fa-solid fa-school"></i></div>
            <div class="small text-white-50 text-uppercase font-weight-700">Class Teacher Assignment</div>
            <div class="widget-number" style="font-size: 1.8rem; height: 57px; padding-top: 10px;">
                <?php if ($ownClass): ?>
                    <?= htmlspecialchars($ownClass['grade_name']) ?> - <?= htmlspecialchars($ownClass['section_name']) ?>
                <?php else: ?>
                    None Assigned
                <?php endif; ?>
            </div>
            <p class="text-white-50 small mb-0">Designated class teacher role</p>
        </div>
    </div>
</div>

<div class="row">
    <!-- Class Attendance Warnings (<80%) -->
    <div class="col-lg-7 col-md-12 mb-4">
        <div class="premium-card h-100">
            <div class="premium-card-header d-flex justify-content-between align-items-center">
                <span class="card-title-lg">
                    <i class="fa-solid fa-bell text-danger me-2"></i>Attendance Alerts (< 80%)
                </span>
                <?php if ($ownClass): ?>
                    <span class="badge bg-danger">Class: <?= htmlspecialchars($ownClass['grade_name']) ?> - <?= htmlspecialchars($ownClass['section_name']) ?></span>
                <?php endif; ?>
            </div>

            <?php if (!$ownClass): ?>
                <div class="text-center py-5 text-muted">
                    <i class="fa-solid fa-user-tie fs-1 mb-3"></i>
                    <p class="mb-0">You are not mapped as a Class Teacher.</p>
                    <small>Class teacher alerts and notifications will display when you are assigned to a class.</small>
                </div>
            <?php else: ?>
                <?php if (empty($attendanceWarnings)): ?>
                    <div class="text-center py-5 text-success">
                        <i class="fa-solid fa-circle-check fs-1 mb-3"></i>
                        <p class="mb-0 font-weight-700">Excellent Attendance Records!</p>
                        <small class="text-muted">No students in your class have attendance rates below 80%.</small>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning border-0 bg-warning bg-opacity-10 text-dark rounded-3 small mb-3">
                        <i class="fa-solid fa-triangle-exclamation me-2 text-warning"></i>The following students have missed significant classes and may require parental contact.
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-hover align-middle m-0" style="font-size: 0.95rem;">
                            <thead>
                                <tr class="text-muted border-bottom">
                                    <th>Admission No</th>
                                    <th>Student Name</th>
                                    <th>Attendance %</th>
                                    <th>Marked Days</th>
                                    <th>Parent Contact</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($attendanceWarnings as $alert): ?>
                                    <tr>
                                        <td><code><?= htmlspecialchars($alert['admission_number']) ?></code></td>
                                        <td><strong><?= htmlspecialchars($alert['full_name']) ?></strong></td>
                                        <td>
                                            <span class="badge bg-danger p-2 rounded-2"><?= $alert['percentage'] ?>%</span>
                                        </td>
                                        <td><?= $alert['present_days'] ?> / <?= $alert['total_days'] ?> days</td>
                                        <td><i class="fa-solid fa-phone me-1 text-muted"></i> <?= htmlspecialchars($alert['parent_contact']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Quick Shortcuts panel -->
    <div class="col-lg-5 col-md-12 mb-4">
        <div class="premium-card h-100">
            <div class="premium-card-header">
                <span class="card-title-lg"><i class="fa-solid fa-wand-magic-sparkles text-primary me-2"></i>Quick Operations</span>
            </div>
            
            <div class="list-group list-group-flush gap-2">
                <a href="index.php?route=teacher/attendance" class="list-group-item list-group-item-action border-0 rounded-3 py-3 px-4 d-flex align-items-center bg-light">
                    <i class="fa-solid fa-calendar-check text-primary fs-4 me-3"></i>
                    <div>
                        <strong class="d-block">Daily Attendance Registry</strong>
                        <span class="small text-muted">Mark or update student daily registers</span>
                    </div>
                </a>
                <a href="index.php?route=teacher/marks" class="list-group-item list-group-item-action border-0 rounded-3 py-3 px-4 d-flex align-items-center bg-light">
                    <i class="fa-solid fa-file-invoice text-success fs-4 me-3"></i>
                    <div>
                        <strong class="d-block">Enter Term Exam Marks</strong>
                        <span class="small text-muted">Input subject marks for Grades 3 to 11</span>
                    </div>
                </a>
                <a href="index.php?route=teacher/practicals" class="list-group-item list-group-item-action border-0 rounded-3 py-3 px-4 d-flex align-items-center bg-light">
                    <i class="fa-solid fa-palette text-warning fs-4 me-3"></i>
                    <div>
                        <strong class="d-block">Practical Evaluations</strong>
                        <span class="small text-muted">Evaluate Grades 1 & 2 skills & talents</span>
                    </div>
                </a>
                <a href="index.php?route=teacher/reports" class="list-group-item list-group-item-action border-0 rounded-3 py-3 px-4 d-flex align-items-center bg-light">
                    <i class="fa-solid fa-file-signature text-info fs-4 me-3"></i>
                    <div>
                        <strong class="d-block">Student Report Cards</strong>
                        <span class="small text-muted">Generate rankings and print report cards</span>
                    </div>
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
