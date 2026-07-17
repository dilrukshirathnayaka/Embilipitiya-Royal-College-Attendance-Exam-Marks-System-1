<?php
$pageTitle = 'Student Report Card';
require_once __DIR__ . '/../layouts/header.php';

$student = $reportData['student'];
$summary = $reportData['summary'];
$subjectsList = $reportData['subjects'];
$attendance = $reportData['attendance'];
$comments = $reportData['comments'];

$isPrimary = ($classInfo['grade_name'] === 'Grade 1' || $classInfo['grade_name'] === 'Grade 2');

// Helpers for grading criteria
if (!function_exists('getGradeSymbol')) {
    function getGradeSymbol($mark) {
        if ($mark === null || $mark === '') return 'Absent';
        $val = floatval($mark);
        if ($val >= 75) return 'A';
        if ($val >= 65) return 'B';
        if ($val >= 50) return 'C';
        if ($val >= 35) return 'S';
        return 'W';
    }
}

if (!function_exists('getGradeText')) {
    function getGradeText($mark) {
        if ($mark === null || $mark === '') return 'Absent';
        $val = floatval($mark);
        if ($val >= 75) return 'Excellent';
        if ($val >= 65) return 'Very Good';
        if ($val >= 50) return 'Good';
        if ($val >= 35) return 'Simple Pass';
        return 'Weak';
    }
}
?>

<div class="row mb-4 no-print">
    <div class="col-md-6">
        <h2 class="font-weight-800 text-dark">Student Terminal Report Card</h2>
        <p class="text-muted">Review performance metrics, record teacher remarks, and generate printable report transcripts.</p>
    </div>
    <div class="col-md-6 text-end">
        <a href="index.php?route=teacher/reports&class_id=<?= $classId ?>&term_id=<?= $termId ?>" class="btn btn-outline-secondary rounded-3 px-4 me-2">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to List
        </a>
        <button onclick="window.print()" class="btn btn-primary rounded-3 shadow px-4 me-2">
            <i class="fa-solid fa-print me-1"></i> Print Report Card
        </button>
        <a href="index.php?route=teacher/reports/send_sms&student_id=<?= $student['id'] ?>&class_id=<?= $classId ?>&term_id=<?= $termId ?>" class="btn btn-success rounded-3 shadow px-4">
            <i class="fa-solid fa-paper-plane me-1"></i> Send SMS to Parent
        </a>
    </div>
</div>

<div class="row">
    <!-- Left panel: Class Teacher Comments Form (No Print) -->
    <div class="col-lg-4 col-md-12 mb-4 no-print">
        <div class="premium-card">
            <div class="premium-card-header">
                <span class="card-title-lg"><i class="fa-solid fa-comment-dots text-primary me-2"></i>Class Teacher Remarks</span>
            </div>
            
            <form action="index.php?route=teacher/reports/save_comments" method="POST">
                <input type="hidden" name="student_id" value="<?= $student['id'] ?>">
                <input type="hidden" name="class_id" value="<?= $classId ?>">
                <input type="hidden" name="term_id" value="<?= $termId ?>">
                
                <div class="mb-3">
                    <label class="form-label font-weight-600">Enter Terminal Remarks / Advice</label>
                    <textarea class="form-control" name="comments" rows="6" placeholder="Write remarks on behavior, academic progress, and advice for the next term..." required><?= htmlspecialchars($comments['comments'] ?? '') ?></textarea>
                </div>
                
                <button type="submit" class="btn btn-gold w-100 py-2">
                    <i class="fa-solid fa-floppy-disk me-2"></i>Save Teacher Remarks
                </button>
            </form>
        </div>
    </div>

    <!-- Right panel: The printable report card itself -->
    <div class="<?= $isPrimary ? 'col-lg-12' : 'col-lg-8' ?> col-md-12 mb-4">
        <div class="report-card-print-preview report-card-print">
            
            <!-- School Emblem Header -->
            <div class="report-header text-center">
                <!-- Golden Crest Emblem -->
                <svg viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg" style="width: 80px; height: 80px;" class="mb-2">
                    <polygon points="50,5 90,25 90,65 50,95 10,65 10,25" fill="#0d2b45" stroke="#d4af37" stroke-width="4"/>
                    <path d="M50,15 L78,32 L78,60 L50,82 L22,60 L22,32 Z" fill="#d4af37" opacity="0.9"/>
                    <text x="50" y="55" font-family="'Outfit', sans-serif" font-weight="900" font-size="26" fill="#0d2b45" text-anchor="middle">ERC</text>
                    <path d="M30,73 L50,85 L70,73" fill="none" stroke="#d4af37" stroke-width="3"/>
                </svg>
                
                <div class="report-title-main">EMBILIPITIYA ROYAL COLLEGE</div>
                <div class="report-subtitle">Student Terminal Evaluation Progress Report</div>
                <div class="text-muted small">Embilipitiya, Sri Lanka | Tel: 047-2230111</div>
            </div>

            <!-- Student Demographics Block -->
            <div class="row mb-4">
                <div class="col-md-8 col-sm-8">
                    <table class="table table-sm table-borderless m-0">
                        <tr>
                            <td class="font-weight-600 text-muted" style="width: 150px;">Student Name:</td>
                            <td class="font-weight-700 text-dark"><?= htmlspecialchars($student['full_name']) ?></td>
                        </tr>
                        <tr>
                            <td class="font-weight-600 text-muted">Admission No:</td>
                            <td class="font-weight-700"><code><?= htmlspecialchars($student['admission_number']) ?></code></td>
                        </tr>
                        <tr>
                            <td class="font-weight-600 text-muted">Class & Section:</td>
                            <td><?= htmlspecialchars($classInfo['grade_name']) ?> - <?= htmlspecialchars($classInfo['section_name']) ?></td>
                        </tr>
                        <tr>
                            <td class="font-weight-600 text-muted">Academic Term:</td>
                            <td>Term ID <?= $termId ?> (Year: 2026)</td>
                        </tr>
                    </table>
                </div>
                <div class="col-md-4 col-sm-4 text-end">
                    <?php if (!empty($student['photo']) && file_exists(UPLOAD_DIR . $student['photo'])): ?>
                        <img src="uploads/<?= $student['photo'] ?>" class="student-avatar-lg" alt="Student Photo">
                    <?php else: ?>
                        <!-- Static crest box if no photo -->
                        <div class="student-avatar-lg d-inline-flex align-items-center justify-content-center bg-light text-muted">
                            <i class="fa-solid fa-graduation-cap fs-1"></i>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Evaluation Marks / Practicals Table -->
            <?php if (!$isPrimary): ?>
                <!-- Grades 3 to 11 layout -->
                <div class="mb-4">
                    <h5 class="font-weight-700 text-dark border-bottom pb-2 mb-3">Academic Performance Registry</h5>
                    <table class="table table-bordered align-middle text-center" style="font-size: 0.95rem;">
                        <thead class="table-light">
                            <tr>
                                <th class="text-start">Subject Title</th>
                                <th>Marks Obtained</th>
                                <th>Subject Grade</th>
                                <th>Remarks</th>
                                <th>Subject Teacher</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($subjectsList as $sub): ?>
                                <tr>
                                    <td class="text-start font-weight-600"><?= htmlspecialchars($sub['subject_name']) ?></td>
                                    <td>
                                        <strong class="<?= $sub['mark'] === null ? 'text-danger' : 'text-dark' ?>">
                                            <?= $sub['mark'] !== null ? number_format($sub['mark'], 2) : 'Absent' ?>
                                        </strong>
                                    </td>
                                    <td>
                                        <span class="badge <?= $sub['mark'] === null || $sub['mark'] < 35 ? 'bg-danger' : 'bg-success' ?> p-2 rounded-2">
                                            <?= getGradeSymbol($sub['mark']) ?>
                                        </span>
                                    </td>
                                    <td><?= getGradeText($sub['mark']) ?></td>
                                    <td class="small text-muted"><?= htmlspecialchars($sub['teacher_name'] ?? 'Unassigned') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Academic rankings summaries -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <h5 class="font-weight-700 text-dark border-bottom pb-2 mb-3">Assessment Summary</h5>
                        <table class="table table-sm table-borderless">
                            <tr>
                                <td class="font-weight-600 text-muted" style="width: 180px;">Total Term Marks:</td>
                                <td><strong class="fs-5 text-dark"><?= number_format($summary['total_marks'], 2) ?></strong></td>
                            </tr>
                            <tr>
                                <td class="font-weight-600 text-muted">Term Average:</td>
                                <td><strong class="fs-5 text-primary"><?= number_format($summary['average_marks'], 2) ?>%</strong></td>
                            </tr>
                        </table>
                    </div>
                    
                    <div class="col-md-6">
                        <h5 class="font-weight-700 text-dark border-bottom pb-2 mb-3">Classroom Standings</h5>
                        <table class="table table-sm table-borderless">
                            <tr>
                                <td class="font-weight-600 text-muted" style="width: 180px;">Class Section Rank:</td>
                                <td><span class="badge bg-dark fs-6 px-3"><?= $summary['class_rank'] ?></span></td>
                            </tr>
                            <tr>
                                <td class="font-weight-600 text-muted">Grade Overall Rank:</td>
                                <td><span class="badge bg-secondary fs-6 px-3"><?= $summary['grade_rank'] ?></span></td>
                            </tr>
                            <tr>
                                <td class="font-weight-600 text-muted">Rank Position Change:</td>
                                <td>
                                    <?php if ($summary['position_change'] === null): ?>
                                        <span class="text-success small font-weight-600">New Entry</span>
                                    <?php elseif ($summary['position_change'] > 0): ?>
                                        <span class="text-success font-weight-700"><i class="fa-solid fa-caret-up"></i> +<?= $summary['position_change'] ?> (Improved)</span>
                                    <?php elseif ($summary['position_change'] < 0): ?>
                                        <span class="text-danger font-weight-700"><i class="fa-solid fa-caret-down"></i> <?= $summary['position_change'] ?> (Declined)</span>
                                    <?php else: ?>
                                        <span class="text-muted"><i class="fa-solid fa-minus"></i> 0 (Steady)</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
            <?php else: ?>
                <!-- Grades 1 to 2 layout (Practical Evaluations) -->
                <div class="mb-4">
                    <h5 class="font-weight-700 text-dark border-bottom pb-2 mb-3">Practical Skill Evaluations Registry</h5>
                    <table class="table table-bordered align-middle" style="font-size: 0.95rem;">
                        <thead class="table-light text-center">
                            <tr>
                                <th>Practical Activity Title</th>
                                <th style="width: 140px;">Score (1-10)</th>
                                <th>Qualitative Progress Remarks / Feedback</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($subjectsList as $eval): ?>
                                <tr>
                                    <td class="font-weight-600 text-dark"><?= htmlspecialchars($eval['subject_name']) ?></td>
                                    <td class="text-center font-weight-800 text-primary">
                                        <?= ($eval['mark'] !== null) ? number_format($eval['mark'], 1) . ' / 10' : '<span class="text-danger font-weight-normal small">Not Graded</span>' ?>
                                    </td>
                                    <td class="text-muted small"><?= htmlspecialchars($eval['comments'] ?? 'No feedback recorded.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <!-- Attendance summary -->
            <div class="mb-4">
                <h5 class="font-weight-700 text-dark border-bottom pb-2 mb-3">Daily Attendance Record</h5>
                <div class="row align-items-center">
                    <div class="col-md-7">
                        <table class="table table-sm table-borderless m-0">
                            <tr>
                                <td class="font-weight-600 text-muted" style="width: 220px;">Total School Days:</td>
                                <td><strong><?= intval($attendance['total_days']) ?> Days</strong></td>
                            </tr>
                            <tr>
                                <td class="font-weight-600 text-muted">Days Attended Present:</td>
                                <td class="text-success"><strong><?= intval($attendance['present_days']) ?> Days</strong></td>
                            </tr>
                            <tr>
                                <td class="font-weight-600 text-muted">Days Excused / Absent:</td>
                                <td class="text-danger"><strong><?= intval($attendance['absent_days']) ?> Days</strong> (Absent) | <strong><?= intval($attendance['leave_days']) ?> Days</strong> (Leave)</td>
                            </tr>
                        </table>
                    </div>
                    
                    <div class="col-md-5 text-end">
                        <div class="pe-4">
                            <span class="d-block small text-muted font-weight-600 uppercase">Attendance Rate</span>
                            <span class="fs-2 font-weight-800 text-dark"><?= number_format($attendance['percentage'], 1) ?>%</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Teacher Remarks & Comments block -->
            <div class="mb-5">
                <h5 class="font-weight-700 text-dark border-bottom pb-2 mb-3">Class Teacher Assessment Remarks</h5>
                <div class="p-3 border rounded-3 bg-light" style="min-height: 80px; font-style: italic;">
                    <?= !empty($comments['comments']) ? nl2br(htmlspecialchars($comments['comments'])) : '<span class="text-muted small">No class teacher remarks recorded for this terminal evaluation yet. Use the comments editor panel to add.</span>' ?>
                </div>
            </div>

            <!-- Signatures line (Sign Off) -->
            <div class="row mt-5">
                <div class="col-6">
                    <div class="signature-space">
                        ..................................................<br>
                        Class Teacher Signature
                    </div>
                </div>
                <div class="col-6">
                    <div class="signature-space">
                        ..................................................<br>
                        Principal Signature / Stamp
                    </div>
                </div>
            </div>
            
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
