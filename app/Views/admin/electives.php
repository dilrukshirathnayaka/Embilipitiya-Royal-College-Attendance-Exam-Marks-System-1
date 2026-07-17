<?php
$pageTitle = 'Assign Electives';
require_once __DIR__ . '/../layouts/header.php';
?>

<div class="row mb-4">
    <div class="col-md-12">
        <h2 class="font-weight-800 text-dark">Grades 10 & 11 Electives Assignment</h2>
        <p class="text-muted">Students in Grade 10 and 11 must be assigned one subject from each of the three elective groups (Group 1, Group 2, and Group 3) for marks calculation.</p>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="premium-card">
            <div class="premium-card-header d-flex justify-content-between align-items-center">
                <span class="card-title-lg"><i class="fa-solid fa-layer-group text-primary me-2"></i>Students Optional Subjects Registry</span>
                <span class="badge bg-dark">Academic Year: <?= htmlspecialchars($activeYear['year'] ?? '') ?></span>
            </div>
            
            <div class="table-responsive">
                <table class="table custom-table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Admission No</th>
                            <th>Student Name</th>
                            <th>Class Section</th>
                            <th>Group 1 Subject</th>
                            <th>Group 2 Subject</th>
                            <th>Group 3 Subject</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($students)): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">No active Grade 10 or 11 students registered in the system.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($students as $s): ?>
                                <?php 
                                    $assigned = $assignments[$s['id']] ?? []; 
                                ?>
                                <tr id="row-student-<?= $s['id'] ?>">
                                    <form action="index.php?route=admin/electives/assign" method="POST">
                                        <input type="hidden" name="student_id" value="<?= $s['id'] ?>">
                                        
                                        <td><code class="fw-bold"><?= htmlspecialchars($s['admission_number']) ?></code></td>
                                        <td><strong><?= htmlspecialchars($s['full_name']) ?></strong></td>
                                        <td><span class="badge bg-primary bg-opacity-10 text-primary p-2 rounded-2"><?= htmlspecialchars($s['grade_name']) ?> - <?= htmlspecialchars($s['section_name']) ?></span></td>
                                        
                                        <!-- Group 1 Dropdown -->
                                        <td>
                                            <select class="form-select form-select-sm" name="group_1">
                                                <option value="">-- Select Group 1 --</option>
                                                <?php foreach ($group1 as $g): ?>
                                                    <option value="<?= $g['id'] ?>" <?= in_array($g['id'], $assigned) ? 'selected' : '' ?>><?= htmlspecialchars($g['name']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                        
                                        <!-- Group 2 Dropdown -->
                                        <td>
                                            <select class="form-select form-select-sm" name="group_2">
                                                <option value="">-- Select Group 2 --</option>
                                                <?php foreach ($group2 as $g): ?>
                                                    <option value="<?= $g['id'] ?>" <?= in_array($g['id'], $assigned) ? 'selected' : '' ?>><?= htmlspecialchars($g['name']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                        
                                        <!-- Group 3 Dropdown -->
                                        <td>
                                            <select class="form-select form-select-sm" name="group_3">
                                                <option value="">-- Select Group 3 --</option>
                                                <?php foreach ($group3 as $g): ?>
                                                    <option value="<?= $g['id'] ?>" <?= in_array($g['id'], $assigned) ? 'selected' : '' ?>><?= htmlspecialchars($g['name']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                        
                                        <td class="text-end">
                                            <button type="submit" class="btn btn-sm btn-gold px-3 rounded-3"><i class="fa-solid fa-floppy-disk me-1"></i> Save</button>
                                        </td>
                                    </form>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
