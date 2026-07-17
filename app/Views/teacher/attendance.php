<?php
$pageTitle = 'Record Daily Attendance';
require_once __DIR__ . '/../layouts/header.php';
?>

<div class="row mb-4">
    <div class="col-md-12">
        <h2 class="font-weight-800 text-dark">Daily Attendance Registry</h2>
        <p class="text-muted">Choose an assigned class and specify the date to log daily student attendance records.</p>
    </div>
</div>

<!-- Class and Date Selectors -->
<div class="premium-card mb-4">
    <form action="index.php" method="GET" class="row g-3 align-items-end">
        <input type="hidden" name="route" value="teacher/attendance">
        
        <div class="col-md-5">
            <label class="form-label font-weight-600">Choose Classroom</label>
            <select class="form-select" name="class_id" required>
                <option value="">Select a Classroom...</option>
                <?php foreach ($classes as $cl): ?>
                    <option value="<?= $cl['id'] ?>" <?= ($selectedClassId === intval($cl['id'])) ? 'selected' : '' ?>><?= htmlspecialchars($cl['grade_name']) ?> - <?= htmlspecialchars($cl['section_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="col-md-5">
            <label class="form-label font-weight-600">Register Date</label>
            <input type="date" class="form-control" name="date" value="<?= htmlspecialchars($selectedDate) ?>" max="<?= date('Y-m-d') ?>" required>
        </div>
        
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100 py-2"><i class="fa-solid fa-list-check me-2"></i>Load Register</button>
        </div>
    </form>
</div>

<!-- Attendance Form Registry Grid -->
<?php if ($selectedClassId > 0): ?>
    <div class="premium-card">
        <div class="premium-card-header d-flex justify-content-between align-items-center">
            <div>
                <span class="card-title-lg"><i class="fa-solid fa-clipboard-user text-primary me-2"></i>Register for Class <?= htmlspecialchars($classInfo['grade_name']) ?> - <?= htmlspecialchars($classInfo['section_name']) ?></span>
                <span class="d-block text-muted small mt-1">Total active students: <?= count($attendanceList) ?></span>
            </div>
            <span class="badge bg-dark px-3 py-2"><i class="fa-solid fa-calendar-day me-2 text-warning"></i><?= date('F d, Y', strtotime($selectedDate)) ?></span>
        </div>

        <form action="index.php?route=teacher/attendance/save" method="POST">
            <input type="hidden" name="class_id" value="<?= $selectedClassId ?>">
            <input type="hidden" name="date" value="<?= htmlspecialchars($selectedDate) ?>">

            <div class="table-responsive">
                <table class="table custom-table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Student Photo</th>
                            <th>Admission No</th>
                            <th>Full Name</th>
                            <th>Gender</th>
                            <th class="text-center" style="width: 320px;">Attendance Registry</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($attendanceList)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No students enrolled in this class.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($attendanceList as $s): ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($s['photo']) && file_exists(UPLOAD_DIR . $s['photo'])): ?>
                                            <img src="uploads/<?= $s['photo'] ?>" class="student-avatar" alt="Photo">
                                        <?php else: ?>
                                            <svg class="student-avatar" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
                                                <circle cx="50" cy="50" r="50" fill="#e4e9f2"/>
                                                <circle cx="50" cy="35" r="20" fill="#a0aec0"/>
                                                <path d="M15,85 C15,65 30,55 50,55 C70,55 85,65 85,85 Z" fill="#a0aec0"/>
                                            </svg>
                                        <?php endif; ?>
                                    </td>
                                    <td><code class="fw-bold"><?= htmlspecialchars($s['admission_number']) ?></code></td>
                                    <td><strong><?= htmlspecialchars($s['full_name']) ?></strong></td>
                                    <td><?= htmlspecialchars($s['gender']) ?></td>
                                    <td>
                                        <div class="d-flex justify-content-center">
                                            <!-- Present Radio -->
                                            <div class="form-check form-check-inline mx-2">
                                                <input class="form-check-input btn-check" type="radio" name="attendance[<?= $s['student_id'] ?>]" id="pres-<?= $s['student_id'] ?>" value="Present" <?= ($s['status'] === 'Present' || $s['status'] === null) ? 'checked' : '' ?>>
                                                <label class="btn btn-outline-success px-3 rounded-3" for="pres-<?= $s['student_id'] ?>"><i class="fa-solid fa-circle-check me-1"></i>Present</label>
                                            </div>
                                            <!-- Absent Radio -->
                                            <div class="form-check form-check-inline mx-2">
                                                <input class="form-check-input btn-check" type="radio" name="attendance[<?= $s['student_id'] ?>]" id="abs-<?= $s['student_id'] ?>" value="Absent" <?= ($s['status'] === 'Absent') ? 'checked' : '' ?>>
                                                <label class="btn btn-outline-danger px-3 rounded-3" for="abs-<?= $s['student_id'] ?>"><i class="fa-solid fa-circle-xmark me-1"></i>Absent</label>
                                            </div>
                                            <!-- Leave Radio -->
                                            <div class="form-check form-check-inline mx-2">
                                                <input class="form-check-input btn-check" type="radio" name="attendance[<?= $s['student_id'] ?>]" id="leave-<?= $s['student_id'] ?>" value="Leave" <?= ($s['status'] === 'Leave') ? 'checked' : '' ?>>
                                                <label class="btn btn-outline-warning px-3 rounded-3" for="leave-<?= $s['student_id'] ?>"><i class="fa-solid fa-clock-rotate-left me-1"></i>Leave</label>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if (!empty($attendanceList)): ?>
                <div class="text-end mt-4">
                    <button type="submit" class="btn btn-primary btn-lg rounded-3 shadow px-5">
                        <i class="fa-solid fa-cloud-arrow-up me-2 text-warning"></i>Save Daily Attendance Register
                    </button>
                </div>
            <?php endif; ?>
        </form>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
