<?php
$pageTitle = 'Practical Activity Evaluations';
require_once __DIR__ . '/../layouts/header.php';
?>

<div class="row mb-4">
    <div class="col-md-12">
        <h2 class="font-weight-800 text-dark">Primary Grades Practical Evaluations</h2>
        <p class="text-muted">Evaluate students (Grades 1 to 2) on practical skill activities, aesthetic talents, and social skills development.</p>
    </div>
</div>

<!-- Selector Form filters -->
<div class="premium-card mb-4">
    <form action="index.php" method="GET" class="row g-3 align-items-end">
        <input type="hidden" name="route" value="teacher/practicals">
        
        <div class="col-md-4">
            <label class="form-label font-weight-600">Select Primary Classroom</label>
            <select class="form-select" name="class_id" onchange="this.form.submit()" required>
                <option value="">Choose Class...</option>
                <?php foreach ($classes as $cl): ?>
                    <!-- Only show Grade 1 and 2 -->
                    <?php if ($cl['grade_name'] === 'Grade 1' || $cl['grade_name'] === 'Grade 2'): ?>
                        <option value="<?= $cl['id'] ?>" <?= ($selectedClassId === intval($cl['id'])) ? 'selected' : '' ?>><?= htmlspecialchars($cl['grade_name']) ?> - <?= htmlspecialchars($cl['section_name']) ?></option>
                    <?php endif; ?>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="col-md-4">
            <label class="form-label font-weight-600">Select Activity</label>
            <select class="form-select" name="activity_id" required>
                <option value="">Choose Activity...</option>
                <?php foreach ($activities as $act): ?>
                    <option value="<?= $act['id'] ?>" <?= ($selectedActivityId === intval($act['id'])) ? 'selected' : '' ?>><?= htmlspecialchars($act['name']) ?></option>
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
            <button type="submit" class="btn btn-primary w-100 py-2"><i class="fa-solid fa-wand-magic-sparkles me-2 text-warning"></i>Load Grid</button>
        </div>
    </form>
</div>

<!-- Practical evaluations input grid -->
<?php if ($selectedClassId > 0 && $selectedActivityId > 0 && $selectedTermId > 0): ?>
    <div class="premium-card">
        <div class="premium-card-header d-flex justify-content-between align-items-center">
            <div>
                <span class="card-title-lg"><i class="fa-solid fa-palette text-primary me-2"></i>Practical Skill Assessment Registry</span>
                <span class="d-block text-muted small mt-1">Class: <?= htmlspecialchars($classInfo['grade_name']) ?>-<?= htmlspecialchars($classInfo['section_name']) ?> | Assessment Target: <?= count($studentsList) ?> Students</span>
            </div>
            <span class="badge bg-gold text-dark px-3 py-2 font-weight-700">Grades 1-2 Practical Evaluations</span>
        </div>

        <div class="alert alert-info border-0 bg-info bg-opacity-10 text-dark rounded-3 small mb-4">
            <i class="fa-solid fa-circle-info me-2 text-info"></i>
            <strong>Evaluation System:</strong> Grade 1 and 2 students are evaluated on a score range from <strong>1 to 10</strong>. 
            Select a score and input descriptive qualitative feedback comments in the text box. Leave score blank to exclude/remove evaluation.
        </div>

        <form action="index.php?route=teacher/practicals/save" method="POST">
            <input type="hidden" name="class_id" value="<?= $selectedClassId ?>">
            <input type="hidden" name="activity_id" value="<?= $selectedActivityId ?>">
            <input type="hidden" name="term_id" value="<?= $selectedTermId ?>">

            <div class="table-responsive">
                <table class="table custom-table table-hover align-middle">
                    <thead>
                        <tr>
                            <th style="width: 150px;">Admission No</th>
                            <th>Student Name</th>
                            <th style="width: 160px;">Score (1 to 10)</th>
                            <th>Qualitative Feedback Remarks / Comments</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($studentsList)): ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">No active students registered for this class section.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($studentsList as $s): ?>
                                <tr>
                                    <td><code class="fw-bold"><?= htmlspecialchars($s['admission_number']) ?></code></td>
                                    <td><strong><?= htmlspecialchars($s['full_name']) ?></strong></td>
                                    <td>
                                        <select class="form-select font-weight-700 text-center" name="evals[<?= $s['student_id'] ?>][score]">
                                            <option value="">-- Clear --</option>
                                            <?php for ($score = 1; $score <= 10; $score++): ?>
                                                <option value="<?= $score ?>" <?= ($s['score'] !== null && intval($s['score']) === $score) ? 'selected' : '' ?>><?= $score ?> / 10</option>
                                            <?php endfor; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <textarea class="form-control form-control-sm" name="evals[<?= $s['student_id'] ?>][comments]" rows="1" placeholder="e.g. Excellent progress in group activities and reading."><?= htmlspecialchars($s['comments'] ?? '') ?></textarea>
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
                        <i class="fa-solid fa-floppy-disk me-2 text-warning"></i>Save Practical Evaluations
                    </button>
                </div>
            <?php endif; ?>
        </form>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
