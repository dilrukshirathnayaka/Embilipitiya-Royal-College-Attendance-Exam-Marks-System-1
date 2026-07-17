<?php
$pageTitle = 'User Accounts';
require_once __DIR__ . '/../layouts/header.php';
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h2 class="font-weight-800 text-dark">User Credentials Accounts Management</h2>
        <p class="text-muted">Create administrative credentials or map teacher profiles to secure login credentials.</p>
    </div>
    <div class="col-md-4 text-end">
        <button class="btn btn-primary rounded-3 shadow" data-bs-toggle="modal" data-bs-target="#addUserModal">
            <i class="fa-solid fa-user-plus me-2 text-warning"></i>Create User Account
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
                            <th>Username</th>
                            <th>Role Access</th>
                            <th>Associated Teacher Profile</th>
                            <th>Email Address</th>
                            <th>Date Created</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)): ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">No login accounts configured yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($users as $u): ?>
                                <tr>
                                    <td><strong class="text-dark"><i class="fa-solid fa-user-shield me-2 text-muted"></i><?= htmlspecialchars($u['username']) ?></strong></td>
                                    <td>
                                        <?php if ($u['role'] === 'admin'): ?>
                                            <span class="badge bg-danger bg-opacity-10 text-danger p-2 rounded-2">Administrator</span>
                                        <?php else: ?>
                                            <span class="badge bg-info bg-opacity-10 text-info p-2 rounded-2">Teacher Login</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($u['role'] === 'teacher' && $u['teacher_name']): ?>
                                            <span class="text-primary font-weight-600"><?= htmlspecialchars($u['teacher_name']) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted italic small">N/A (Admin Account)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($u['email'] ?? '-') ?></td>
                                    <td><?= date('Y-m-d H:i', strtotime($u['created_at'])) ?></td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-outline-primary rounded-3 me-2" onclick="editUser(
                                            '<?= $u['id'] ?>',
                                            '<?= htmlspecialchars($u['username'], ENT_QUOTES) ?>',
                                            '<?= htmlspecialchars($u['email'], ENT_QUOTES) ?>'
                                        )"><i class="fa-solid fa-pen-to-square"></i> Edit</button>
                                        <a href="index.php?route=admin/users/delete&id=<?= $u['id'] ?>" class="btn btn-sm btn-outline-danger rounded-3 <?= ($u['id'] == $_SESSION['user_id']) ? 'disabled opacity-50' : '' ?>" onclick="return confirm('Confirm user account deletion?')"><i class="fa-solid fa-trash-can"></i> Delete</a>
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

<!-- Modal: Create User -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header bg-primary text-white rounded-top-4 border-0 py-3">
                <h5 class="modal-title font-weight-700" id="addUserModalLabel"><i class="fa-solid fa-user-plus me-2 text-warning"></i>Create User Account</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="index.php?route=admin/users/create" method="POST">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label font-weight-600">Username <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="username" placeholder="e.g. johan123" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-600">Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" name="password" placeholder="Min 6 characters" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-600">Email Address <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" name="email" placeholder="e.g. name@embilipitiyaroyal.lk" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label font-weight-600">Access Role <span class="text-danger">*</span></label>
                        <select class="form-select" name="role" id="userRoleSelect" required>
                            <option value="admin">Administrator</option>
                            <option value="teacher">Teacher</option>
                        </select>
                    </div>

                    <div class="mb-3 d-none" id="teacherSelectBlock">
                        <label class="form-label font-weight-600">Select Teacher Profile Mapping <span class="text-danger">*</span></label>
                        <select class="form-select" name="teacher_id" id="teacherSelectField">
                            <option value="">-- Choose Teacher Profile --</option>
                            <?php foreach ($availableTeachers as $t): ?>
                                <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['full_name']) ?> (<?= htmlspecialchars($t['email']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Links credentials to their assigned classes and evaluations registry.</small>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-outline-secondary rounded-3 px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-3 px-4">Create Account</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Edit User -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header bg-primary text-white rounded-top-4 border-0 py-3">
                <h5 class="modal-title font-weight-700" id="editUserModalLabel"><i class="fa-solid fa-user-gear me-2 text-warning"></i>Edit User Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="index.php?route=admin/users/edit" method="POST">
                <input type="hidden" name="id" id="edit-user-id">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label font-weight-600">Username <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="username" id="edit-user-username" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-600">Email Address <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" name="email" id="edit-user-email" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-600">Change Password (Optional)</label>
                        <input type="password" class="form-control" name="password" placeholder="Leave blank to keep current password">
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
document.addEventListener("DOMContentLoaded", function() {
    const roleSelect = document.getElementById("userRoleSelect");
    const teacherBlock = document.getElementById("teacherSelectBlock");
    const teacherField = document.getElementById("teacherSelectField");
    
    if (roleSelect && teacherBlock) {
        roleSelect.addEventListener("change", function() {
            if (this.value === "teacher") {
                teacherBlock.classList.remove("d-none");
                teacherField.setAttribute("required", "required");
            } else {
                teacherBlock.classList.add("d-none");
                teacherField.removeAttribute("required");
            }
        });
    }
});

function editUser(id, username, email) {
    document.getElementById('edit-user-id').value = id;
    document.getElementById('edit-user-username').value = username;
    document.getElementById('edit-user-email').value = email;
    new bootstrap.Modal(document.getElementById('editUserModal')).show();
}
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
