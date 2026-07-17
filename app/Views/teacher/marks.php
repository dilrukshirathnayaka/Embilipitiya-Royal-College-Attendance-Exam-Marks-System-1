<?php
$pageTitle = 'Enter Exam Marks';
require_once __DIR__ . '/../layouts/header.php';
?>

<div class="row mb-4">
    <div class="col-md-12">
        <h2 class="font-weight-800 text-dark">Written Examinations Mark Entry</h2>
        <p class="text-muted">Enter or update terminal evaluation written exam marks (Grades 3 to 11) for classes and subjects under your instruction.</p>
    </div>
</div>

<!-- Class, Subject & Term filters -->
<div class="premium-card mb-4">
    <form action="index.php" method="GET" class="row g-3 align-items-end">
        <input type="hidden" name="route" value="teacher/marks">
        
        <div class="col-md-4">
            <label class="form-label font-weight-600">Select Classroom</label>
            <select class="form-select" name="class_id" onchange="this.form.submit()" required>
                <option value="">Choose Class...</option>
                <?php foreach ($classes as $cl): ?>
                    <!-- Exclude grade 1 & 2 for written exams -->
                    <?php if ($cl['grade_name'] !== 'Grade 1' && $cl['grade_name'] !== 'Grade 2'): ?>
                        <option value="<?= $cl['id'] ?>" <?= ($selectedClassId === intval($cl['id'])) ? 'selected' : '' ?>><?= htmlspecialchars($cl['grade_name']) ?> - <?= htmlspecialchars($cl['section_name']) ?></option>
                    <?php endif; ?>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="col-md-4">
            <label class="form-label font-weight-600">Select Subject</label>
            <select class="form-select" name="subject_id" required>
                <option value="">Choose Subject...</option>
                <?php foreach ($subjects as $s): ?>
                    <option value="<?= $s['id'] ?>" <?= ($selectedSubjectId === intval($s['id'])) ? 'selected' : '' ?>><?= htmlspecialchars($s['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="col-md-2">
            <label class="form-label font-weight-600">Assessment Term</label>
            <select class="form-select" name="term_id" required>
                <option value="">Choose Term...</option>
                <?php foreach ($terms as $t): ?>
                    <option value="<?= $t['id'] ?>" <?= ($selectedTermId === intval($t['id'])) ? 'selected' : '' ?>><?= htmlspecialchars($t['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100 py-2"><i class="fa-solid fa-cloud-arrow-down me-2"></i>Fetch Grid</button>
        </div>
    </form>
</div>

<!-- Marks input grid -->
<?php if ($selectedClassId > 0 && $selectedSubjectId > 0 && $selectedTermId > 0): ?>
    <div class="premium-card">
        <div class="premium-card-header d-flex justify-content-between align-items-center">
            <div>
                <span class="card-title-lg"><i class="fa-solid fa-file-signature text-primary me-2"></i>Written Exam Marks Registry</span>
                <span class="d-block text-muted small mt-1">Class: <?= htmlspecialchars($classInfo['grade_name']) ?>-<?= htmlspecialchars($classInfo['section_name']) ?> | Active Students: <?= count($studentsList) ?></span>
            </div>
            <span class="badge bg-dark px-3 py-2">Grades 3-11 Marks Entry</span>
        </div>

        <div class="alert alert-warning border-0 bg-warning bg-opacity-10 text-dark rounded-3 small mb-4">
            <i class="fa-solid fa-triangle-exclamation me-2 text-warning"></i>
            <strong>Important Instructions:</strong> Enter scores in the range of <strong>0.00 to 100.00</strong>. 
            If a student is <strong>Absent</strong> or not graded, clear the input box (leave empty) and save. Empty cells exclude them from final average and ranking calculations.
        </div>

        <form action="index.php?route=teacher/marks/save" method="POST">
            <input type="hidden" name="class_id" value="<?= $selectedClassId ?>">
            <input type="hidden" name="subject_id" value="<?= $selectedSubjectId ?>">
            <input type="hidden" name="term_id" value="<?= $selectedTermId ?>">

            <div class="table-responsive">
                <table class="table custom-table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Admission No</th>
                            <th>Student Name</th>
                            <th class="text-center" style="width: 250px;">Written Mark (Max 100)</th>
                            <th class="text-center">Status Indicator</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($studentsList)): ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">No active students registered for this class/subject mapping.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($studentsList as $s): ?>
                                <tr>
                                    <td><code class="fw-bold"><?= htmlspecialchars($s['admission_number']) ?></code></td>
                                    <td><strong><?= htmlspecialchars($s['full_name']) ?></strong></td>
                                    <td>
                                        <div class="input-group">
                                            <input type="number" step="0.01" min="0" max="100" class="form-control text-center fs-5 font-weight-700 mark-input" name="marks[<?= $s['student_id'] ?>]" value="<?= ($s['mark'] !== null) ? htmlspecialchars(floatval($s['mark'])) : '' ?>" placeholder="Absent / --" oninput="validateMarkInput(this)">
                                            <span class="input-group-text bg-light font-weight-700">/ 100</span>
                                        </div>
                                    </td>
                                    <td class="text-center text-status-indicator">
                                        <?php if ($s['mark'] !== null): ?>
                                            <span class="badge bg-success bg-opacity-10 text-success px-3 py-2 rounded-2"><i class="fa-solid fa-circle-check me-1"></i>Graded</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger bg-opacity-10 text-danger px-3 py-2 rounded-2"><i class="fa-solid fa-user-slash me-1"></i>Absent / Empty</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if (!empty($studentsList)): ?>
                <div class="text-end mt-4">
                    <button type="submit" class="btn btn-primary btn-lg rounded-3 shadow px-5">
                        <i class="fa-solid fa-circle-check me-2 text-warning"></i>Save Class Exam Marks
                    </button>
                </div>
            <?php endif; ?>
        </form>
    </div>
<?php endif; ?>

<script>
function validateMarkInput(input) {
    const val = parseFloat(input.value);
    const indicator = input.closest('tr').querySelector('.text-status-indicator');
    
    if (input.value === '') {
        indicator.innerHTML = '<span class="badge bg-danger bg-opacity-10 text-danger px-3 py-2 rounded-2"><i class="fa-solid fa-user-slash me-1"></i>Absent / Empty</span>';
        return;
    }
    
    if (val < 0 || val > 100 || isNaN(val)) {
        input.classList.add('is-invalid');
        indicator.innerHTML = '<span class="badge bg-danger p-2"><i class="fa-solid fa-xmark-circle me-1"></i>Invalid Range</span>';
    } else {
        input.classList.remove('is-invalid');
        indicator.innerHTML = '<span class="badge bg-success bg-opacity-10 text-success px-3 py-2 rounded-2"><i class="fa-solid fa-circle-check me-1"></i>Graded</span>';
    }
}
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
