<?php
$pageTitle = 'Manage Teachers';
require_once __DIR__ . '/../layouts/header.php';
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h2 class="font-weight-800 text-dark">Teacher Profiles Management</h2>
        <p class="text-muted">Register teachers, update contact information, and audit user login mapping.</p>
    </div>
    <div class="col-md-4 text-end">
        <button class="btn btn-primary rounded-3 shadow" data-bs-toggle="modal" data-bs-target="#addTeacherModal">
            <i class="fa-solid fa-user-plus me-2 text-warning"></i>Register New Teacher
        </button>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="premium-card">
            <div class="table-responsive">
                <table class="table custom-table table-hover">
                    <thead>
                        <tr>
                            <th>Teacher Number</th>
                            <th>Full Name</th>
                            <th>Email Address</th>
                            <th>Contact Number</th>
                            <th>User Login</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($teachers)): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">No teacher profiles registered in the system yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($teachers as $t): ?>
                                <tr>
                                    <td><code class="fw-bold"><?= htmlspecialchars($t['teacher_number']) ?></code></td>
                                    <td><strong><?= htmlspecialchars($t['full_name']) ?></strong></td>
                                    <td><?= htmlspecialchars($t['email']) ?></td>
                                    <td><?= htmlspecialchars($t['contact_number']) ?></td>
                                    <td>
                                        <?php if ($t['username']): ?>
                                            <span class="badge bg-primary rounded-3 p-2"><i class="fa-solid fa-user-check me-1"></i><?= htmlspecialchars($t['username']) ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-light text-muted rounded-3 p-2"><i class="fa-solid fa-user-slash me-1"></i>Unmapped</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($t['status'] === 'active'): ?>
                                            <span class="badge bg-success bg-opacity-10 text-success p-2 rounded-2"><i class="fa-solid fa-circle-check me-1"></i>Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger bg-opacity-10 text-danger p-2 rounded-2"><i class="fa-solid fa-circle-xmark me-1"></i>Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-outline-primary rounded-3 me-2" onclick="editTeacher(
                                            '<?= $t['id'] ?>',
                                            '<?= htmlspecialchars($t['teacher_number'], ENT_QUOTES) ?>',
                                            '<?= htmlspecialchars($t['full_name'], ENT_QUOTES) ?>',
                                            '<?= htmlspecialchars($t['email'], ENT_QUOTES) ?>',
                                            '<?= htmlspecialchars($t['contact_number'], ENT_QUOTES) ?>',
                                            '<?= $t['status'] ?>'
                                        )"><i class="fa-solid fa-pen-to-square"></i> Edit</button>
                                        <a href="index.php?route=admin/teachers/delete&id=<?= $t['id'] ?>" class="btn btn-sm btn-outline-danger rounded-3" onclick="return confirm('Are you sure you want to delete this teacher? This will unlink their user account if active.')"><i class="fa-solid fa-trash-can"></i> Delete</a>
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

<!-- Modal: Register Teacher -->
<div class="modal fade" id="addTeacherModal" tabindex="-1" aria-labelledby="addTeacherModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header bg-primary text-white rounded-top-4 border-0 py-3">
                <h5 class="modal-title font-weight-700" id="addTeacherModalLabel"><i class="fa-solid fa-user-plus me-2 text-warning"></i>Register New Teacher</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="index.php?route=admin/teachers/create" method="POST">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label font-weight-600">Teacher Number (Unique ID) <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="teacher_number" placeholder="e.g. T-2026-005" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-600">Full Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="full_name" placeholder="e.g. Mrs. Anoma Wickramasinghe" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-600">Email Address <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" name="email" placeholder="e.g. anoma@embilipitiyaroyal.lk" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-600">Contact Number</label>
                        <input type="text" class="form-control" name="contact_number" placeholder="e.g. 0771234567">
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-600">Status</label>
                        <select class="form-select" name="status">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-outline-secondary rounded-3 px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-3 px-4">Register Profile</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Edit Teacher -->
<div class="modal fade" id="editTeacherModal" tabindex="-1" aria-labelledby="editTeacherModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header bg-primary text-white rounded-top-4 border-0 py-3">
                <h5 class="modal-title font-weight-700" id="editTeacherModalLabel"><i class="fa-solid fa-user-pen me-2 text-warning"></i>Edit Teacher Profile</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="index.php?route=admin/teachers/edit" method="POST">
                <input type="hidden" name="id" id="edit-id">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label font-weight-600">Teacher Number (Unique ID) <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="teacher_number" id="edit-number" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-600">Full Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="full_name" id="edit-name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-600">Email Address <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" name="email" id="edit-email" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-600">Contact Number</label>
                        <input type="text" class="form-control" name="contact_number" id="edit-contact">
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-600">Status</label>
                        <select class="form-select" name="status" id="edit-status">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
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
function editTeacher(id, number, name, email, contact, status) {
    document.getElementById('edit-id').value = id;
    document.getElementById('edit-number').value = number;
    document.getElementById('edit-name').value = name;
    document.getElementById('edit-email').value = email;
    document.getElementById('edit-contact').value = contact;
    document.getElementById('edit-status').value = status;
    new bootstrap.Modal(document.getElementById('editTeacherModal')).show();
}
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
