<?php
$pageTitle = 'Class Reports & Rankings';
require_once __DIR__ . '/../layouts/header.php';
?>

<div class="row mb-4">
    <div class="col-md-12">
        <h2 class="font-weight-800 text-dark">Classroom Terminal Performance Reports</h2>
        <p class="text-muted">Generate final rankings, compile class average summaries, and review student terminal report cards.</p>
    </div>
</div>

<!-- Class & Term Selectors -->
<div class="premium-card mb-4">
    <form action="index.php" method="GET" class="row g-3 align-items-end">
        <input type="hidden" name="route" value="teacher/reports">
        
        <div class="col-md-5">
            <label class="form-label font-weight-600">Select Classroom</label>
            <select class="form-select" name="class_id" required>
                <option value="">Choose Class...</option>
                <?php foreach ($classes as $cl): ?>
                    <option value="<?= $cl['id'] ?>" <?= ($selectedClassId === intval($cl['id'])) ? 'selected' : '' ?>><?= htmlspecialchars($cl['grade_name']) ?> - <?= htmlspecialchars($cl['section_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="col-md-5">
            <label class="form-label font-weight-600">Assessment Term</label>
            <select class="form-select" name="term_id" required>
                <option value="">Choose Term...</option>
                <?php foreach ($terms as $t): ?>
                    <option value="<?= $t['id'] ?>" <?= ($selectedTermId === intval($t['id'])) ? 'selected' : '' ?>><?= htmlspecialchars($t['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100 py-2"><i class="fa-solid fa-square-poll-vertical me-2"></i>Review Class</button>
        </div>
    </form>
</div>

<!-- Report Summary panel -->
<?php if ($selectedClassId > 0 && $selectedTermId > 0): ?>
    <?php 
        $isPrimary = ($classInfo['grade_name'] === 'Grade 1' || $classInfo['grade_name'] === 'Grade 2');
    ?>
    
    <div class="premium-card">
        <div class="premium-card-header d-flex justify-content-between align-items-center">
            <div>
                <span class="card-title-lg">
                    <i class="fa-solid fa-file-invoice text-primary me-2"></i>
                    Performance List for Class <?= htmlspecialchars($classInfo['grade_name']) ?> - <?= htmlspecialchars($classInfo['section_name']) ?>
                </span>
                <span class="d-block text-muted small mt-1">Assessment Term: Term ID <?= $selectedTermId ?></span>
            </div>
            
            <div class="no-print">
                <a href="index.php?route=teacher/reports/send_class_sms&class_id=<?= $selectedClassId ?>&term_id=<?= $selectedTermId ?>" class="btn btn-success rounded-3 shadow-sm px-4 me-2">
                    <i class="fa-solid fa-paper-plane me-2"></i>Notify All Parents via SMS
                </a>
                <?php if (!$isPrimary): ?>
                    <a href="index.php?route=teacher/reports/generate&class_id=<?= $selectedClassId ?>&term_id=<?= $selectedTermId ?>" class="btn btn-gold rounded-3 shadow-sm px-4">
                        <i class="fa-solid fa-calculator me-2"></i>Compute & Update Term Rankings
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <?php if (empty($studentsPerformance)): ?>
            <!-- Empty state warnings -->
            <div class="text-center py-5">
                <i class="fa-solid fa-triangle-exclamation text-warning fs-1 mb-3"></i>
                <h4 class="font-weight-700">No Performance Data Found</h4>
                <?php if (!$isPrimary): ?>
                    <p class="text-muted">Rankings and averages have not been processed or compiled for this class and term yet.</p>
                    <div class="mt-3">
                        <a href="index.php?route=teacher/reports/generate&class_id=<?= $selectedClassId ?>&term_id=<?= $selectedTermId ?>" class="btn btn-primary rounded-3 px-4">
                            <i class="fa-solid fa-bolt me-2 text-warning"></i>Generate Rankings Now
                        </a>
                    </div>
                <?php else: ?>
                    <p class="text-muted">No practical evaluations have been recorded for this class in the selected term yet.</p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table custom-table table-hover align-middle text-center">
                    <thead>
                        <tr>
                            <?php if (!$isPrimary): ?>
                                <th>Class Rank</th>
                            <?php endif; ?>
                            <th>Admission No</th>
                            <th class="text-start">Student Name</th>
                            <th>Attendance %</th>
                            <?php if (!$isPrimary): ?>
                                <th>Total Marks</th>
                                <th>Average Mark</th>
                                <th>Position Change</th>
                            <?php else: ?>
                                <th>Activities Graded</th>
                                <th>Average Score</th>
                            <?php endif; ?>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($studentsPerformance as $row): ?>
                            <tr>
                                <?php if (!$isPrimary): ?>
                                    <td>
                                        <span class="badge bg-primary p-2 rounded-2 fs-6">
                                            <?= intval($row['class_rank']) ?>
                                        </span>
                                    </td>
                                <?php endif; ?>
                                
                                <td><code class="fw-bold"><?= htmlspecialchars($row['admission_number']) ?></code></td>
                                <td class="text-start"><strong><?= htmlspecialchars($row['full_name']) ?></strong></td>
                                
                                <td>
                                    <?php 
                                        $attPercentage = isset($row['attendance_percentage']) ? floatval($row['attendance_percentage']) : 0.00;
                                        $badgeClass = ($attPercentage < 80) ? 'bg-danger' : 'bg-success';
                                    ?>
                                    <span class="badge <?= $badgeClass ?> bg-opacity-10 text-<?= ($attPercentage < 80) ? 'danger' : 'success' ?> p-2 rounded-2">
                                        <?= number_format($attPercentage, 1) ?>%
                                    </span>
                                </td>

                                <?php if (!$isPrimary): ?>
                                    <td><strong class="text-dark"><?= number_format($row['total_marks'], 2) ?></strong></td>
                                    <td><strong class="text-primary"><?= number_format($row['average_marks'], 2) ?>%</strong></td>
                                    <td>
                                        <?php if ($row['position_change'] === null): ?>
                                            <span class="badge bg-success bg-opacity-10 text-success p-2 rounded-2"><i class="fa-solid fa-plus me-1"></i>New Entry</span>
                                        <?php elseif ($row['position_change'] > 0): ?>
                                            <span class="text-success font-weight-700"><i class="fa-solid fa-caret-up me-1"></i>+<?= $row['position_change'] ?></span>
                                        <?php elseif ($row['position_change'] < 0): ?>
                                            <span class="text-danger font-weight-700"><i class="fa-solid fa-caret-down me-1"></i><?= $row['position_change'] ?></span>
                                        <?php else: ?>
                                            <span class="text-muted"><i class="fa-solid fa-minus me-1"></i>0</span>
                                        <?php endif; ?>
                                    </td>
                                <?php else: ?>
                                    <td><?= intval($row['total_evals']) ?> activities</td>
                                    <td><strong class="text-primary"><?= number_format($row['avg_score'], 1) ?> / 10</strong></td>
                                <?php endif; ?>

                                <td class="text-end">
                                    <a href="index.php?route=teacher/reports/card&student_id=<?= $row['student_id'] ?>&class_id=<?= $selectedClassId ?>&term_id=<?= $selectedTermId ?>" class="btn btn-sm btn-outline-primary rounded-3">
                                        <i class="fa-solid fa-file-invoice me-1"></i> Report Card
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
