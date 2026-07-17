<?php
$pageTitle = 'Manage Students';
require_once __DIR__ . '/../layouts/header.php';
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h2 class="font-weight-800 text-dark">Student Registry Management</h2>
        <p class="text-muted">Register students, modify parent/guardian contacts, assign grade classes, and upload photos.</p>
    </div>
    <div class="col-md-4 text-end">
        <button class="btn btn-primary rounded-3 shadow" data-bs-toggle="modal" data-bs-target="#addStudentModal">
            <i class="fa-solid fa-graduation-cap me-2 text-warning"></i>Register New Student
        </button>
    </div>
</div>

<!-- Search & Filter Controls Panel -->
<div class="premium-card mb-4 no-print">
    <form action="index.php" method="GET" class="row g-3 align-items-end">
        <input type="hidden" name="route" value="admin/students">
        
        <div class="col-md-4">
            <label class="form-label font-weight-600">Search by Name or Admission No.</label>
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                <input type="text" class="form-control border-start-0" name="search" placeholder="e.g. Sachin or S-2026..." value="<?= htmlspecialchars($filters['search']) ?>">
            </div>
        </div>
        
        <div class="col-md-3">
            <label class="form-label font-weight-600">Filter by Grade</label>
            <select class="form-select" name="grade_id">
                <option value="">All Grades</option>
                <?php foreach ($grades as $g): ?>
                    <option value="<?= $g['id'] ?>" <?= ($filters['grade_id'] === intval($g['id'])) ? 'selected' : '' ?>><?= htmlspecialchars($g['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="col-md-2">
            <label class="form-label font-weight-600">Filter by Section</label>
            <select class="form-select" name="section_id">
                <option value="">All</option>
                <?php foreach ($sections as $sec): ?>
                    <option value="<?= $sec['id'] ?>" <?= ($filters['section_id'] === intval($sec['id'])) ? 'selected' : '' ?>><?= htmlspecialchars($sec['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="col-md-2">
            <label class="form-label font-weight-600">Status</label>
            <select class="form-select" name="status">
                <option value="">All Statuses</option>
                <option value="active" <?= ($filters['status'] === 'active') ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= ($filters['status'] === 'inactive') ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>
        
        <div class="col-md-1">
            <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-filter"></i></button>
        </div>
    </form>
</div>

<!-- Student Grid Table -->
<div class="row">
    <div class="col-md-12">
        <div class="premium-card">
            <div class="table-responsive">
                <table class="table custom-table table-hover">
                    <thead>
                        <tr>
                            <th>Photo</th>
                            <th>Admission No</th>
                            <th>Full Name</th>
                            <th>Grade & Section</th>
                            <th>Parent/Guardian</th>
                            <th>Parent Phone</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($students)): ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">No student records match the search parameters.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($students as $s): ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($s['photo']) && file_exists(UPLOAD_DIR . $s['photo'])): ?>
                                            <img src="uploads/<?= $s['photo'] ?>" class="student-avatar" alt="Photo">
                                        <?php else: ?>
                                            <!-- Standard SVG Avatar Placeholder -->
                                            <svg class="student-avatar" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
                                                <circle cx="50" cy="50" r="50" fill="#e4e9f2"/>
                                                <circle cx="50" cy="35" r="20" fill="#a0aec0"/>
                                                <path d="M15,85 C15,65 30,55 50,55 C70,55 85,65 85,85 Z" fill="#a0aec0"/>
                                            </svg>
                                        <?php endif; ?>
                                    </td>
                                    <td><code class="fw-bold"><?= htmlspecialchars($s['admission_number']) ?></code></td>
                                    <td><strong><?= htmlspecialchars($s['full_name']) ?></strong></td>
                                    <td>
                                        <?php if ($s['grade_name']): ?>
                                            <span class="badge bg-primary bg-opacity-10 text-primary p-2 rounded-2"><?= htmlspecialchars($s['grade_name']) ?> - <?= htmlspecialchars($s['section_name']) ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-light text-muted p-2 rounded-2">Not Enrolled</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($s['parent_name']) ?></td>
                                    <td><?= htmlspecialchars($s['parent_contact']) ?></td>
                                    <td>
                                        <?php if ($s['status'] === 'active'): ?>
                                            <span class="badge bg-success bg-opacity-10 text-success p-2 rounded-2">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger bg-opacity-10 text-danger p-2 rounded-2">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-outline-primary rounded-3 me-2" onclick="editStudent(
                                            '<?= $s['id'] ?>',
                                            '<?= htmlspecialchars($s['admission_number'], ENT_QUOTES) ?>',
                                            '<?= htmlspecialchars($s['full_name'], ENT_QUOTES) ?>',
                                            '<?= $s['date_of_birth'] ?>',
                                            '<?= $s['gender'] ?>',
                                            '<?= htmlspecialchars($s['address'], ENT_QUOTES) ?>',
                                            '<?= htmlspecialchars($s['parent_name'], ENT_QUOTES) ?>',
                                            '<?= htmlspecialchars($s['parent_email'] ?? '', ENT_QUOTES) ?>',
                                            '<?= htmlspecialchars($s['parent_contact'], ENT_QUOTES) ?>',
                                            '<?= $s['admission_date'] ?>',
                                            '<?= $s['status'] ?>',
                                            '<?= $s['class_id'] ?? '' ?>'
                                        )"><i class="fa-solid fa-pen-to-square"></i> Edit</button>
                                        <a href="index.php?route=admin/students/delete&id=<?= $s['id'] ?>" class="btn btn-sm btn-outline-danger rounded-3" onclick="return confirm('Are you sure you want to delete this student record permanently? This will remove all their marks and logs.')"><i class="fa-solid fa-trash-can"></i> Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Bar -->
            <?php if ($totalPages > 1): ?>
                <nav class="d-flex justify-content-center mt-4">
                    <ul class="pagination">
                        <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                            <a class="page-link" href="index.php?route=admin/students&page=<?= $page - 1 ?>&search=<?= urlencode($filters['search']) ?>&grade_id=<?= $filters['grade_id'] ?>&section_id=<?= $filters['section_id'] ?>&status=<?= $filters['status'] ?>">Previous</a>
                        </li>
                        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                            <li class="page-item <?= ($p === $page) ? 'active' : '' ?>">
                                <a class="page-link" href="index.php?route=admin/students&page=<?= $p ?>&search=<?= urlencode($filters['search']) ?>&grade_id=<?= $filters['grade_id'] ?>&section_id=<?= $filters['section_id'] ?>&status=<?= $filters['status'] ?>"><?= $p ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
                            <a class="page-link" href="index.php?route=admin/students&page=<?= $page + 1 ?>&search=<?= urlencode($filters['search']) ?>&grade_id=<?= $filters['grade_id'] ?>&section_id=<?= $filters['section_id'] ?>&status=<?= $filters['status'] ?>">Next</a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal: Register Student -->
<div class="modal fade" id="addStudentModal" tabindex="-1" aria-labelledby="addStudentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header bg-primary text-white rounded-top-4 border-0 py-3">
                <h5 class="modal-title font-weight-700" id="addStudentModalLabel"><i class="fa-solid fa-graduation-cap me-2 text-warning"></i>Register New Student</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="index.php?route=admin/students/create" method="POST" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label font-weight-600">Admission Number <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="admission_number" placeholder="e.g. S-2026-050" pattern="S-[0-9]{4}-[0-9]{3}" title="Format must be S-YYYY-XXX (e.g. S-2026-050)" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label font-weight-600">Class & Section <span class="text-danger">*</span></label>
                            <select class="form-select" name="class_id" required>
                                <option value="">Select Target Class...</option>
                                <?php foreach ($classes as $cl): ?>
                                    <option value="<?= $cl['id'] ?>"><?= htmlspecialchars($cl['grade_name']) ?> - <?= htmlspecialchars($cl['section_name']) ?> (Teacher: <?= htmlspecialchars($cl['teacher_name'] ?? 'None') ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-12">
                            <label class="form-label font-weight-600">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="full_name" placeholder="e.g. Sachin Pathum Ranasinghe" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label font-weight-600">Date of Birth <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="date_of_birth" max="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label font-weight-600">Gender <span class="text-danger">*</span></label>
                            <select class="form-select" name="gender" required>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label font-weight-600">Admission Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="admission_date" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label font-weight-600">Permanent Address <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="address" rows="2" placeholder="Street Address, City" required></textarea>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label font-weight-600">Parent / Guardian Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="parent_name" placeholder="Full name of Father/Mother" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label font-weight-600">Parent Email Address <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" name="parent_email" placeholder="e.g. parent@example.com" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label font-weight-600">Parent Contact Number <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="parent_contact" placeholder="e.g. 0771234567" pattern="0[0-9]{9}" title="Please enter a valid 10-digit Sri Lankan phone number starting with 0 (e.g. 0771234567)" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label font-weight-600">Student Photo (Optional)</label>
                            <input type="file" class="form-control" name="photo" accept="image/*">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label font-weight-600">Status</label>
                            <select class="form-select" name="status">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-outline-secondary rounded-3 px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-3 px-4">Register Student</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Edit Student -->
<div class="modal fade" id="editStudentModal" tabindex="-1" aria-labelledby="editStudentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header bg-primary text-white rounded-top-4 border-0 py-3">
                <h5 class="modal-title font-weight-700" id="editStudentModalLabel"><i class="fa-solid fa-user-pen me-2 text-warning"></i>Edit Student Profile</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="index.php?route=admin/students/edit" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="id" id="edit-id">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label font-weight-600">Admission Number <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="admission_number" id="edit-admission-number" pattern="S-[0-9]{4}-[0-9]{3}" title="Format must be S-YYYY-XXX (e.g. S-2026-050)" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label font-weight-600">Class & Section <span class="text-danger">*</span></label>
                            <select class="form-select" name="class_id" id="edit-class-id" required>
                                <option value="">Select Target Class...</option>
                                <?php foreach ($classes as $cl): ?>
                                    <option value="<?= $cl['id'] ?>"><?= htmlspecialchars($cl['grade_name']) ?> - <?= htmlspecialchars($cl['section_name']) ?> (Teacher: <?= htmlspecialchars($cl['teacher_name'] ?? 'None') ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-12">
                            <label class="form-label font-weight-600">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="full_name" id="edit-full-name" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label font-weight-600">Date of Birth <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="date_of_birth" id="edit-dob" max="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label font-weight-600">Gender <span class="text-danger">*</span></label>
                            <select class="form-select" name="gender" id="edit-gender" required>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label font-weight-600">Admission Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="admission_date" id="edit-admission-date" max="<?= date('Y-m-d') ?>" required>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label font-weight-600">Permanent Address <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="address" id="edit-address" rows="2" required></textarea>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label font-weight-600">Parent / Guardian Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="parent_name" id="edit-parent-name" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label font-weight-600">Parent Email Address <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" name="parent_email" id="edit-parent-email" placeholder="e.g. parent@example.com" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label font-weight-600">Parent Contact Number <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="parent_contact" id="edit-parent-contact" pattern="0[0-9]{9}" title="Please enter a valid 10-digit Sri Lankan phone number starting with 0 (e.g. 0771234567)" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label font-weight-600">Update Photo (Optional)</label>
                            <input type="file" class="form-control" name="photo" accept="image/*">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label font-weight-600">Status</label>
                            <select class="form-select" name="status" id="edit-status">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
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
function editStudent(id, admission_number, full_name, date_of_birth, gender, address, parent_name, parent_email, parent_contact, admission_date, status, class_id) {
    document.getElementById('edit-id').value = id;
    document.getElementById('edit-admission-number').value = admission_number;
    document.getElementById('edit-full-name').value = full_name;
    document.getElementById('edit-dob').value = date_of_birth;
    document.getElementById('edit-gender').value = gender;
    document.getElementById('edit-address').value = address;
    document.getElementById('edit-parent-name').value = parent_name;
    document.getElementById('edit-parent-email').value = parent_email;
    document.getElementById('edit-parent-contact').value = parent_contact;
    document.getElementById('edit-admission-date').value = admission_date;
    document.getElementById('edit-status').value = status;
    document.getElementById('edit-class-id').value = class_id;
    new bootstrap.Modal(document.getElementById('editStudentModal')).show();
}
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
