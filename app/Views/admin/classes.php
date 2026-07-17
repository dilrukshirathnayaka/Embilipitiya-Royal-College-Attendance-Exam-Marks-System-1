<?php
// Handle POST action within view for simplicity of routing configurations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['set_active'])) {
        $activeYearId = intval($_POST['active_year_id']);
        try {
            $classModel = new ClassModel();
            $classModel->setActiveAcademicYear($activeYearId);
            logActivity('Changed Active Year', "Active academic year set to ID $activeYearId.");
            setFlash('success', 'Active academic year changed successfully.');
        } catch (Exception $e) {
            setFlash('danger', 'Error setting active year: ' . $e->getMessage());
        }
        redirect('/index.php?route=admin/classes');
    }
    
    if (isset($_POST['add_year'])) {
        $newYear = cleanInput($_POST['new_year']);
        try {
            $classModel = new ClassModel();
            $classModel->createAcademicYear($newYear);
            logActivity('Created Academic Year', "Academic year $newYear created.");
            setFlash('success', "Academic year '$newYear' added successfully.");
        } catch (Exception $e) {
            setFlash('danger', 'Error adding academic year: ' . $e->getMessage());
        }
        redirect('/index.php?route=admin/classes');
    }
}

$pageTitle = 'Manage Classes';
require_once __DIR__ . '/../layouts/header.php';
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h2 class="font-weight-800 text-dark">Class Allocations Management</h2>
        <p class="text-muted">Set up classes for each grade & section, assign class teachers, and configure the active academic year.</p>
    </div>
    <div class="col-md-4 text-end">
        <button class="btn btn-primary rounded-3 shadow" data-bs-toggle="modal" data-bs-target="#addClassModal">
            <i class="fa-solid fa-school-flag me-2 text-warning"></i>Allocate New Class
        </button>
    </div>
</div>

<div class="row">
    <!-- Academic Years Config panel -->
    <div class="col-lg-4 col-md-12 mb-4">
        <div class="premium-card">
            <div class="premium-card-header">
                <span class="card-title-lg"><i class="fa-solid fa-calendar-days text-primary me-2"></i>Academic Years Configuration</span>
            </div>
            
            <form action="index.php?route=admin/classes" method="POST" class="mb-4">
                <!-- Select active year -->
                <div class="mb-3">
                    <label class="form-label font-weight-600">Active Academic Year</label>
                    <div class="input-group">
                        <select class="form-select" name="active_year_id">
                            <?php foreach ($years as $y): ?>
                                <option value="<?= $y['id'] ?>" <?= ($y['is_active']) ? 'selected' : '' ?>><?= htmlspecialchars($y['year']) ?> <?= ($y['is_active']) ? '(Active)' : '' ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" name="set_active" class="btn btn-primary">Set Active</button>
                    </div>
                    <small class="text-muted">All active class enrollments and reports default to this year.</small>
                </div>
            </form>
            
            <hr>
            
            <form action="index.php?route=admin/classes" method="POST" class="mt-3">
                <!-- Add new year -->
                <div class="mb-3">
                    <label class="form-label font-weight-600">Add Academic Year</label>
                    <div class="input-group">
                        <input type="text" class="form-control" name="new_year" placeholder="e.g. 2027" required>
                        <button type="submit" name="add_year" class="btn btn-gold">Add Year</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Classes Grid List -->
    <div class="col-lg-8 col-md-12 mb-4">
        <div class="premium-card">
            <div class="premium-card-header d-flex justify-content-between align-items-center">
                <span class="card-title-lg"><i class="fa-solid fa-school text-primary me-2"></i>Classrooms List</span>
                <span class="badge bg-dark">Academic Year: <?= htmlspecialchars($activeYear['year'] ?? 'None') ?></span>
            </div>
            
            <div class="table-responsive">
                <table class="table custom-table table-hover">
                    <thead>
                        <tr>
                            <th>Grade & Section</th>
                            <th>Class Teacher</th>
                            <th>Academic Year</th>
                            <th>Active Students</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($classes)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No classes allocated for the active academic year yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($classes as $cl): ?>
                                <tr>
                                    <td><strong class="text-dark"><?= htmlspecialchars($cl['grade_name']) ?> - <?= htmlspecialchars($cl['section_name']) ?></strong></td>
                                    <td>
                                        <?php if ($cl['teacher_name']): ?>
                                            <span class="text-primary font-weight-600"><?= htmlspecialchars($cl['teacher_name']) ?></span>
                                        <?php else: ?>
                                            <span class="text-danger small">No Teacher Assigned</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($cl['academic_year']) ?></td>
                                    <td>
                                        <span class="badge bg-secondary p-2 rounded-2"><?= $cl['student_count'] ?> Enrolled</span>
                                    </td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-outline-primary rounded-3 me-2" onclick="editClass(
                                            '<?= $cl['id'] ?>',
                                            '<?= $cl['grade_id'] ?>',
                                            '<?= $cl['section_id'] ?>',
                                            '<?= $cl['teacher_id'] ?? '' ?>',
                                            '<?= $cl['academic_year_id'] ?>'
                                        )"><i class="fa-solid fa-pen-to-square"></i> Edit</button>
                                        <a href="index.php?route=admin/classes/delete&id=<?= $cl['id'] ?>" class="btn btn-sm btn-outline-danger rounded-3" onclick="return confirm('Are you sure you want to delete this class? This will wipe class enrollments.')"><i class="fa-solid fa-trash-can"></i> Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Allocate Class -->
<div class="modal fade" id="addClassModal" tabindex="-1" aria-labelledby="addClassModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header bg-primary text-white rounded-top-4 border-0 py-3">
                <h5 class="modal-title font-weight-700" id="addClassModalLabel"><i class="fa-solid fa-school-flag me-2 text-warning"></i>Allocate New Class</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="index.php?route=admin/classes/create" method="POST">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label font-weight-600">Select Grade <span class="text-danger">*</span></label>
                        <select class="form-select" name="grade_id" required>
                            <?php foreach ($grades as $g): ?>
                                <option value="<?= $g['id'] ?>"><?= htmlspecialchars($g['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-600">Select Section <span class="text-danger">*</span></label>
                        <select class="form-select" name="section_id" required>
                            <?php foreach ($sections as $s): ?>
                                <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-600">Class Teacher Assignment</label>
                        <select class="form-select" name="teacher_id">
                            <option value="">-- No Class Teacher Assigned --</option>
                            <?php foreach ($teachers as $t): ?>
                                <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['full_name']) ?> (<?= htmlspecialchars($t['teacher_number']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-600">Academic Year <span class="text-danger">*</span></label>
                        <select class="form-select" name="academic_year_id" required>
                            <?php foreach ($years as $y): ?>
                                <option value="<?= $y['id'] ?>" <?= ($y['is_active']) ? 'selected' : '' ?>><?= htmlspecialchars($y['year']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-outline-secondary rounded-3 px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-3 px-4">Allocate Class</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Edit Class -->
<div class="modal fade" id="editClassModal" tabindex="-1" aria-labelledby="editClassModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header bg-primary text-white rounded-top-4 border-0 py-3">
                <h5 class="modal-title font-weight-700" id="editClassModalLabel"><i class="fa-solid fa-pen-to-square me-2 text-warning"></i>Edit Class Allocation</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="index.php?route=admin/classes/edit" method="POST">
                <input type="hidden" name="id" id="edit-class-id">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label font-weight-600">Select Grade <span class="text-danger">*</span></label>
                        <select class="form-select" name="grade_id" id="edit-grade-id" required>
                            <?php foreach ($grades as $g): ?>
                                <option value="<?= $g['id'] ?>"><?= htmlspecialchars($g['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-600">Select Section <span class="text-danger">*</span></label>
                        <select class="form-select" name="section_id" id="edit-section-id" required>
                            <?php foreach ($sections as $s): ?>
                                <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-600">Class Teacher Assignment</label>
                        <select class="form-select" name="teacher_id" id="edit-teacher-id">
                            <option value="">-- No Class Teacher Assigned --</option>
                            <?php foreach ($teachers as $t): ?>
                                <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-600">Academic Year <span class="text-danger">*</span></label>
                        <select class="form-select" name="academic_year_id" id="edit-academic-year-id" required>
                            <?php foreach ($years as $y): ?>
                                <option value="<?= $y['id'] ?>"><?= htmlspecialchars($y['year']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-outline-secondary rounded-3 px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-3 px-4">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>



<script>
function editClass(id, gradeId, sectionId, teacherId, yearId) {
    document.getElementById('edit-class-id').value = id;
    document.getElementById('edit-grade-id').value = gradeId;
    document.getElementById('edit-section-id').value = sectionId;
    document.getElementById('edit-teacher-id').value = teacherId;
    document.getElementById('edit-academic-year-id').value = yearId;
    new bootstrap.Modal(document.getElementById('editClassModal')).show();
}
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
