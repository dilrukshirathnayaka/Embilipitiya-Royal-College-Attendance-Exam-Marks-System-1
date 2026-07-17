<?php
$pageTitle = 'Manage Subjects';
require_once __DIR__ . '/../layouts/header.php';
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h2 class="font-weight-800 text-dark">Curriculum & Subjects Allocation</h2>
        <p class="text-muted">Define global subjects for each grade range and assign subject teachers to classes.</p>
    </div>
    <div class="col-md-4 text-end">
        <button class="btn btn-primary rounded-3 shadow mb-2" data-bs-toggle="modal" data-bs-target="#addSubjectModal">
            <i class="fa-solid fa-book-medical me-2 text-warning"></i>Define New Subject
        </button>
    </div>
</div>

<div class="row">
    <!-- Left column: Assign Subject to Class panel -->
    <div class="col-lg-4 col-md-12 mb-4">
        <div class="premium-card">
            <div class="premium-card-header">
                <span class="card-title-lg"><i class="fa-solid fa-chalkboard-user text-primary me-2"></i>Map Subject to Teacher</span>
            </div>
            
            <form action="index.php?route=admin/subjects/assign" method="POST">
                <div class="mb-3">
                    <label class="form-label font-weight-600">Select Class</label>
                    <select class="form-select" name="class_id" required>
                        <option value="">Select a Class...</option>
                        <?php foreach ($classes as $cl): ?>
                            <option value="<?= $cl['id'] ?>"><?= htmlspecialchars($cl['grade_name']) ?> - <?= htmlspecialchars($cl['section_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="mb-3">
                    <label class="form-label font-weight-600">Select Subject</label>
                    <select class="form-select" name="subject_id" required>
                        <option value="">Select a Subject...</option>
                        <?php foreach ($subjects as $s): ?>
                            <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?> (Range: <?= $s['grade_range'] ?><?= $s['is_group_subject'] ? ', Group '.$s['group_number'] : '' ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="mb-3">
                    <label class="form-label font-weight-600">Assign Teacher</label>
                    <select class="form-select" name="teacher_id" required>
                        <option value="">Select Teacher...</option>
                        <?php foreach ($teachers as $t): ?>
                            <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-primary w-100 py-2 mt-2"><i class="fa-solid fa-link me-2 text-warning"></i>Assign Class Subject</button>
            </form>
        </div>
    </div>

    <!-- Right column: Classroom Subject mapping overview -->
    <div class="col-lg-8 col-md-12 mb-4">
        <div class="premium-card">
            <div class="premium-card-header">
                <span class="card-title-lg"><i class="fa-solid fa-table-list text-primary me-2"></i>Classroom Subject Mappings</span>
            </div>
            
            <div class="accordion accordion-flush" id="classSubjectsAccordion">
                <?php if (empty($classes)): ?>
                    <p class="text-center text-muted">No classes defined to map subjects.</p>
                <?php else: ?>
                    <?php foreach ($classes as $index => $cl): ?>
                        <div class="accordion-item border-0 mb-2 bg-light rounded-3 overflow-hidden">
                            <h2 class="accordion-header" id="heading<?= $cl['id'] ?>">
                                <button class="accordion-button collapsed bg-light font-weight-700 text-dark py-3" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?= $cl['id'] ?>" aria-expanded="false" aria-controls="collapse<?= $cl['id'] ?>">
                                    <i class="fa-solid fa-school text-primary me-2"></i><?= htmlspecialchars($cl['grade_name']) ?> - <?= htmlspecialchars($cl['section_name']) ?> 
                                    <span class="badge bg-secondary ms-3 px-2 py-1 rounded-2 fs-7 font-weight-500">
                                        <?php 
                                            $subjectModel = new SubjectModel();
                                            $classSubs = $subjectModel->getClassSubjects($cl['id']);
                                            echo count($classSubs) . ' Subjects';
                                        ?>
                                    </span>
                                </button>
                            </h2>
                            <div id="collapse<?= $cl['id'] ?>" class="accordion-collapse collapse" aria-labelledby="heading<?= $cl['id'] ?>" data-bs-parent="#classSubjectsAccordion">
                                <div class="accordion-body bg-white">
                                    <?php if (empty($classSubs)): ?>
                                        <p class="text-muted small mb-0"><i class="fa-solid fa-circle-exclamation me-1 text-warning"></i>No subjects allocated to this class yet.</p>
                                    <?php else: ?>
                                        <div class="table-responsive">
                                            <table class="table table-sm table-borderless align-middle m-0">
                                                <thead>
                                                    <tr class="text-muted border-bottom small">
                                                        <th>Subject Name</th>
                                                        <th>Type</th>
                                                        <th>Subject Teacher</th>
                                                        <th class="text-end">Action</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($classSubs as $cs): ?>
                                                        <tr class="border-bottom-subtle">
                                                            <td><strong><?= htmlspecialchars($cs['subject_name']) ?></strong></td>
                                                            <td>
                                                                <?php if ($cs['is_group_subject']): ?>
                                                                    <span class="badge bg-warning text-dark">Group <?= $cs['group_number'] ?></span>
                                                                <?php else: ?>
                                                                    <span class="badge bg-light text-secondary">Core</span>
                                                                <?php endif; ?>
                                                            </td>
                                                            <td>
                                                                <span class="text-primary font-weight-600"><?= htmlspecialchars($cs['teacher_name'] ?? 'Unassigned') ?></span>
                                                            </td>
                                                            <td class="text-end">
                                                                <a href="index.php?route=admin/subjects/unassign&class_id=<?= $cl['id'] ?>&subject_id=<?= $cs['subject_id'] ?>" class="btn btn-sm btn-link text-danger text-decoration-none" onclick="return confirm('Remove this subject from the class?')"><i class="fa-solid fa-unlink"></i> Remove</a>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Subjects Catalogue listing -->
<div class="row">
    <div class="col-md-12">
        <div class="premium-card">
            <div class="premium-card-header">
                <span class="card-title-lg"><i class="fa-solid fa-list-check text-primary me-2"></i>Global Subjects Catalogue</span>
            </div>
            
            <div class="table-responsive">
                <table class="table custom-table table-hover">
                    <thead>
                        <tr>
                            <th>Subject Name</th>
                            <th>Grade Range</th>
                            <th>Subject Type</th>
                            <th>Group Identifier</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($subjects)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No global subjects defined in the system.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($subjects as $s): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($s['name']) ?></strong></td>
                                    <td><span class="badge bg-primary bg-opacity-10 text-primary p-2 rounded-2">Grades <?= $s['grade_range'] ?></span></td>
                                    <td>
                                        <?php if ($s['is_group_subject']): ?>
                                            <span class="badge bg-warning bg-opacity-10 text-warning p-2 rounded-2">Group Elective</span>
                                        <?php else: ?>
                                            <span class="badge bg-success bg-opacity-10 text-success p-2 rounded-2">Core Mandatory</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?= $s['is_group_subject'] ? 'Group ' . $s['group_number'] : '-' ?>
                                    </td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-outline-primary rounded-3 me-2" onclick="editSubject(
                                            '<?= $s['id'] ?>',
                                            '<?= htmlspecialchars($s['name'], ENT_QUOTES) ?>',
                                            '<?= $s['grade_range'] ?>',
                                            '<?= $s['is_group_subject'] ?>',
                                            '<?= $s['group_number'] ?? '' ?>'
                                        )"><i class="fa-solid fa-pen-to-square"></i> Edit</button>
                                        <a href="index.php?route=admin/subjects/delete&id=<?= $s['id'] ?>" class="btn btn-sm btn-outline-danger rounded-3" onclick="return confirm('Delete this subject catalog entry? Warning: It will remove exam marks and classroom links.')"><i class="fa-solid fa-trash-can"></i> Delete</a>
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

<!-- Modal: Define Subject -->
<div class="modal fade" id="addSubjectModal" tabindex="-1" aria-labelledby="addSubjectModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header bg-primary text-white rounded-top-4 border-0 py-3">
                <h5 class="modal-title font-weight-700" id="addSubjectModalLabel"><i class="fa-solid fa-book-medical me-2 text-warning"></i>Define New Subject</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="index.php?route=admin/subjects/create" method="POST">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label font-weight-600">Subject Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" placeholder="e.g. Science" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-600">Select Grade Range <span class="text-danger">*</span></label>
                        <select class="form-select" name="grade_range" required>
                            <option value="1-2">Grades 1 to 2</option>
                            <option value="3-5">Grades 3 to 5</option>
                            <option value="6-9">Grades 6 to 9</option>
                            <option value="10-11">Grades 10 to 11</option>
                        </select>
                    </div>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" id="isGroupSubjectSwitch" name="is_group_subject" value="1">
                        <label class="form-check-label font-weight-600" for="isGroupSubjectSwitch">Is this an elective/group subject?</label>
                    </div>
                    <div class="mb-3 d-none" id="groupNumberSelectBlock">
                        <label class="form-label font-weight-600">Select Subject Group (Grades 10/11 only)</label>
                        <select class="form-select" name="group_number">
                            <option value="">-- Select Group --</option>
                            <option value="1">Group 1 (Civics, Geography, Entrepreneurship...)</option>
                            <option value="2">Group 2 (Art, Dancing, Music, Drama)</option>
                            <option value="3">Group 3 (ICT, Health, Food, Agriculture)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-outline-secondary rounded-3 px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-3 px-4">Create Subject</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Edit Subject -->
<div class="modal fade" id="editSubjectModal" tabindex="-1" aria-labelledby="editSubjectModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header bg-primary text-white rounded-top-4 border-0 py-3">
                <h5 class="modal-title font-weight-700" id="editSubjectModalLabel"><i class="fa-solid fa-pen-to-square me-2 text-warning"></i>Edit Subject Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="index.php?route=admin/subjects/edit" method="POST">
                <input type="hidden" name="id" id="edit-sub-id">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label font-weight-600">Subject Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" id="edit-sub-name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-600">Select Grade Range <span class="text-danger">*</span></label>
                        <select class="form-select" name="grade_range" id="edit-sub-range" required>
                            <option value="1-2">Grades 1 to 2</option>
                            <option value="3-5">Grades 3 to 5</option>
                            <option value="6-9">Grades 6 to 9</option>
                            <option value="10-11">Grades 10 to 11</option>
                        </select>
                    </div>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" id="edit-sub-isgroup" name="is_group_subject" value="1">
                        <label class="form-check-label font-weight-600" for="edit-sub-isgroup">Is this an elective/group subject?</label>
                    </div>
                    <div class="mb-3" id="edit-groupNumberSelectBlock">
                        <label class="form-label font-weight-600">Select Subject Group</label>
                        <select class="form-select" name="group_number" id="edit-sub-groupnum">
                            <option value="">-- Select Group --</option>
                            <option value="1">Group 1</option>
                            <option value="2">Group 2</option>
                            <option value="3">Group 3</option>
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
document.addEventListener("DOMContentLoaded", function() {
    // Dynamic form field toggle for ADD modal
    const isGroupSwitch = document.getElementById("isGroupSubjectSwitch");
    const groupBlock = document.getElementById("groupNumberSelectBlock");
    if (isGroupSwitch && groupBlock) {
        isGroupSwitch.addEventListener("change", function() {
            if (this.checked) {
                groupBlock.classList.remove("d-none");
            } else {
                groupBlock.classList.add("d-none");
            }
        });
    }

    // Dynamic form field toggle for EDIT modal
    const editIsGroup = document.getElementById("edit-sub-isgroup");
    const editGroupBlock = document.getElementById("edit-groupNumberSelectBlock");
    if (editIsGroup && editGroupBlock) {
        editIsGroup.addEventListener("change", function() {
            if (this.checked) {
                editGroupBlock.classList.remove("d-none");
            } else {
                editGroupBlock.classList.add("d-none");
            }
        });
    }
});

function editSubject(id, name, range, isGroup, groupNum) {
    document.getElementById('edit-sub-id').value = id;
    document.getElementById('edit-sub-name').value = name;
    document.getElementById('edit-sub-range').value = range;
    
    const isGroupCheckbox = document.getElementById('edit-sub-isgroup');
    const groupBlock = document.getElementById('edit-groupNumberSelectBlock');
    
    if (parseInt(isGroup) === 1) {
        isGroupCheckbox.checked = true;
        groupBlock.classList.remove("d-none");
    } else {
        isGroupCheckbox.checked = false;
        groupBlock.classList.add("d-none");
    }
    
    document.getElementById('edit-sub-groupnum').value = groupNum || "";
    new bootstrap.Modal(document.getElementById('editSubjectModal')).show();
}
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
