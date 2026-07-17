<?php

class AdminController {
    private $studentModel;
    private $teacherModel;
    private $classModel;
    private $subjectModel;
    private $userModel;
    private $logModel;

    public function __construct() {
        requireRole('admin');
        $this->studentModel = new StudentModel();
        $this->teacherModel = new TeacherModel();
        $this->classModel = new ClassModel();
        $this->subjectModel = new SubjectModel();
        $this->userModel = new UserModel();
        $this->logModel = new LogModel();
    }

    public function dashboard() {
        $stats = [
            'students' => $this->studentModel->getCount(['status' => 'active']),
            'teachers' => count($this->teacherModel->getActiveTeachers()),
            'classes' => count($this->classModel->getAll()),
            'users' => count($this->userModel->getAllUsers())
        ];

        // Fetch recent logs (last 5)
        $recentLogs = $this->logModel->getLogs(5, 0);

        // Fetch attendance stats for today across the school
        $db = Database::getConnection();
        $todayStr = date('Y-m-d');
        $stmtTodayAtt = $db->prepare("
            SELECT 
                SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present,
                SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) as absent,
                SUM(CASE WHEN status = 'Leave' THEN 1 ELSE 0 END) as leave_count,
                COUNT(*) as total
            FROM attendance WHERE date = ?
        ");
        $stmtTodayAtt->execute([$todayStr]);
        $todayAttendance = $stmtTodayAtt->fetch();

        // Render view
        require_once __DIR__ . '/../Views/admin/dashboard.php';
    }

    // --- TEACHER CRUD ---

    public function teachers() {
        $teachers = $this->teacherModel->getAll();
        require_once __DIR__ . '/../Views/admin/teachers.php';
    }

    public function createTeacher() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = [
                'teacher_number' => cleanInput($_POST['teacher_number']),
                'full_name' => cleanInput($_POST['full_name']),
                'email' => cleanInput($_POST['email']),
                'contact_number' => cleanInput($_POST['contact_number']),
                'status' => cleanInput($_POST['status'] ?? 'active')
            ];

            if (empty($data['teacher_number']) || empty($data['full_name']) || empty($data['email'])) {
                setFlash('danger', 'Please fill in all required fields.');
            } else {
                try {
                    $this->teacherModel->create($data);
                    logActivity('Created Teacher', "Teacher {$data['full_name']} ({$data['teacher_number']}) was created.");
                    setFlash('success', 'Teacher profile created successfully.');
                    redirect('/index.php?route=admin/teachers');
                } catch (Exception $e) {
                    setFlash('danger', 'Error creating teacher: ' . $e->getMessage());
                }
            }
        }
        redirect('/index.php?route=admin/teachers');
    }

    public function editTeacher() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = intval($_POST['id']);
            $data = [
                'teacher_number' => cleanInput($_POST['teacher_number']),
                'full_name' => cleanInput($_POST['full_name']),
                'email' => cleanInput($_POST['email']),
                'contact_number' => cleanInput($_POST['contact_number']),
                'status' => cleanInput($_POST['status'])
            ];

            if (empty($data['teacher_number']) || empty($data['full_name']) || empty($data['email'])) {
                setFlash('danger', 'Please fill in all required fields.');
            } else {
                try {
                    $this->teacherModel->update($id, $data);
                    logActivity('Updated Teacher', "Teacher ID $id ({$data['full_name']}) was updated.");
                    setFlash('success', 'Teacher profile updated successfully.');
                } catch (Exception $e) {
                    setFlash('danger', 'Error updating teacher: ' . $e->getMessage());
                }
            }
        }
        redirect('/index.php?route=admin/teachers');
    }

    public function deleteTeacher() {
        if (isset($_GET['id'])) {
            $id = intval($_GET['id']);
            try {
                $teacher = $this->teacherModel->getById($id);
                $this->teacherModel->delete($id);
                logActivity('Deleted Teacher', "Teacher ID $id ({$teacher['full_name']}) was deleted.");
                setFlash('success', 'Teacher profile deleted successfully.');
            } catch (Exception $e) {
                setFlash('danger', 'Error deleting teacher (it may be linked to classes/subjects): ' . $e->getMessage());
            }
        }
        redirect('/index.php?route=admin/teachers');
    }

    // --- STUDENT CRUD ---

    public function students() {
        $filters = [
            'search' => cleanInput($_GET['search'] ?? ''),
            'grade_id' => intval($_GET['grade_id'] ?? 0),
            'section_id' => intval($_GET['section_id'] ?? 0),
            'status' => cleanInput($_GET['status'] ?? '')
        ];

        $page = intval($_GET['page'] ?? 1);
        $limit = 15;
        $offset = ($page - 1) * $limit;

        $students = $this->studentModel->getAll($filters, $limit, $offset);
        $totalStudents = $this->studentModel->getCount($filters);
        $totalPages = ceil($totalStudents / $limit);

        // Fetch lists for filters
        $grades = $this->classModel->getGrades();
        $sections = $this->classModel->getSections();
        $classes = $this->classModel->getAll();

        require_once __DIR__ . '/../Views/admin/students.php';
    }

    public function createStudent() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = [
                'admission_number' => cleanInput($_POST['admission_number']),
                'full_name' => cleanInput($_POST['full_name']),
                'date_of_birth' => cleanInput($_POST['date_of_birth']),
                'gender' => cleanInput($_POST['gender']),
                'address' => cleanInput($_POST['address']),
                'parent_name' => cleanInput($_POST['parent_name']),
                'parent_email' => cleanInput($_POST['parent_email'] ?? ''),
                'parent_contact' => cleanInput($_POST['parent_contact']),
                'admission_date' => cleanInput($_POST['admission_date']),
                'status' => cleanInput($_POST['status'] ?? 'active')
            ];

            $classId = intval($_POST['class_id']);
            $activeYear = $this->classModel->getActiveAcademicYear();

            // Handle Photo Upload
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $fileTmpPath = $_FILES['photo']['tmp_name'];
                $fileName = $_FILES['photo']['name'];
                $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                $newFileName = time() . '_' . $data['admission_number'] . '.' . $fileExtension;
                
                $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
                if (in_array($fileExtension, $allowedExtensions)) {
                    if (move_uploaded_file($fileTmpPath, UPLOAD_DIR . $newFileName)) {
                        $data['photo'] = $newFileName;
                    }
                }
            }

            if (empty($data['admission_number']) || empty($data['full_name']) || empty($classId) || empty($data['parent_email'])) {
                setFlash('danger', 'Please fill in all required fields, including parent email.');
            } elseif (!filter_var($data['parent_email'], FILTER_VALIDATE_EMAIL)) {
                setFlash('danger', 'Invalid parent email address format.');
            } else {
                try {
                    $studentId = $this->studentModel->create($data, $classId, $activeYear['id']);
                    logActivity('Created Student', "Student {$data['full_name']} ({$data['admission_number']}) was created and enrolled in Class ID $classId.");
                    
                    // Send SMS notification to parent/guardian
                    try {
                        $classInfo = $this->classModel->getById($classId);
                        $className = ($classInfo) ? $classInfo['grade_name'] . ' - ' . $classInfo['section_name'] : 'assigned class';
                        $message = "Dear {$data['parent_name']}, {$data['full_name']} (Admission No: {$data['admission_number']}) has been successfully enrolled in {$className} at Embilipitiya Royal College. Thank you.";
                        SmsHelper::send($data['parent_name'], $data['parent_contact'], $message);
                    } catch (Exception $smsEx) {
                        error_log("Failed to send enrollment SMS: " . $smsEx->getMessage());
                    }

                    // Send welcome email to parent
                    $emailSuccess = false;
                    try {
                        $studentInfo = $this->studentModel->getById($studentId);
                        if ($studentInfo) {
                            $emailSuccess = EmailHelper::sendRegistrationEmail($studentInfo);
                        }
                    } catch (Exception $mailEx) {
                        error_log("Failed to send welcome email: " . $mailEx->getMessage());
                    }

                    if ($emailSuccess) {
                        setFlash('success', 'Student registered successfully. Welcome email sent to the parent.');
                    } else {
                        setFlash('warning', 'Student registered successfully, but the welcome email could not be sent.');
                    }
                } catch (Exception $e) {
                    setFlash('danger', 'Error creating student: ' . $e->getMessage());
                }
            }
        }
        redirect('/index.php?route=admin/students');
    }

    public function editStudent() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = intval($_POST['id']);
            $data = [
                'admission_number' => cleanInput($_POST['admission_number']),
                'full_name' => cleanInput($_POST['full_name']),
                'date_of_birth' => cleanInput($_POST['date_of_birth']),
                'gender' => cleanInput($_POST['gender']),
                'address' => cleanInput($_POST['address']),
                'parent_name' => cleanInput($_POST['parent_name']),
                'parent_email' => cleanInput($_POST['parent_email'] ?? ''),
                'parent_contact' => cleanInput($_POST['parent_contact']),
                'admission_date' => cleanInput($_POST['admission_date']),
                'status' => cleanInput($_POST['status'])
            ];

            $classId = intval($_POST['class_id']);
            $activeYear = $this->classModel->getActiveAcademicYear();

            // Handle Photo Upload
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $fileTmpPath = $_FILES['photo']['tmp_name'];
                $fileName = $_FILES['photo']['name'];
                $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                $newFileName = time() . '_' . $data['admission_number'] . '.' . $fileExtension;

                $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
                if (in_array($fileExtension, $allowedExtensions)) {
                    if (move_uploaded_file($fileTmpPath, UPLOAD_DIR . $newFileName)) {
                        $data['photo'] = $newFileName;
                    }
                }
            }

            if (empty($data['admission_number']) || empty($data['full_name']) || empty($classId) || empty($data['parent_email'])) {
                setFlash('danger', 'Please fill in all required fields, including parent email.');
            } elseif (!filter_var($data['parent_email'], FILTER_VALIDATE_EMAIL)) {
                setFlash('danger', 'Invalid parent email address format.');
            } else {
                try {
                    $this->studentModel->update($id, $data, $classId, $activeYear['id']);
                    logActivity('Updated Student', "Student ID $id ({$data['full_name']}) was updated.");
                    setFlash('success', 'Student record updated successfully.');
                } catch (Exception $e) {
                    setFlash('danger', 'Error updating student: ' . $e->getMessage());
                }
            }
        }
        redirect('/index.php?route=admin/students');
    }

    public function deleteStudent() {
        if (isset($_GET['id'])) {
            $id = intval($_GET['id']);
            try {
                $student = $this->studentModel->getById($id);
                $this->studentModel->delete($id);
                logActivity('Deleted Student', "Student ID $id ({$student['full_name']}) was deleted.");
                setFlash('success', 'Student record deleted successfully.');
            } catch (Exception $e) {
                setFlash('danger', 'Error deleting student: ' . $e->getMessage());
            }
        }
        redirect('/index.php?route=admin/students');
    }

    // --- CLASS CRUD ---

    public function classes() {
        $classes = $this->classModel->getAll();
        $teachers = $this->teacherModel->getActiveTeachers();
        $grades = $this->classModel->getGrades();
        $sections = $this->classModel->getSections();
        $years = $this->classModel->getAcademicYears();
        $activeYear = $this->classModel->getActiveAcademicYear();

        require_once __DIR__ . '/../Views/admin/classes.php';
    }

    public function createClass() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $gradeId = intval($_POST['grade_id']);
            $sectionId = intval($_POST['section_id']);
            $teacherId = intval($_POST['teacher_id']);
            $yearId = intval($_POST['academic_year_id']);

            try {
                $this->classModel->create($gradeId, $sectionId, $teacherId, $yearId);
                logActivity('Created Class', "Class Grade ID $gradeId, Section ID $sectionId created.");
                setFlash('success', 'Class created successfully.');
            } catch (Exception $e) {
                setFlash('danger', 'Error creating class (it may already exist for this academic year): ' . $e->getMessage());
            }
        }
        redirect('/index.php?route=admin/classes');
    }

    public function editClass() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = intval($_POST['id']);
            $gradeId = intval($_POST['grade_id']);
            $sectionId = intval($_POST['section_id']);
            $teacherId = intval($_POST['teacher_id']);
            $yearId = intval($_POST['academic_year_id']);

            try {
                $this->classModel->update($id, $gradeId, $sectionId, $teacherId, $yearId);
                logActivity('Updated Class', "Class ID $id updated.");
                setFlash('success', 'Class details updated successfully.');
            } catch (Exception $e) {
                setFlash('danger', 'Error updating class: ' . $e->getMessage());
            }
        }
        redirect('/index.php?route=admin/classes');
    }

    public function deleteClass() {
        if (isset($_GET['id'])) {
            $id = intval($_GET['id']);
            try {
                $this->classModel->delete($id);
                logActivity('Deleted Class', "Class ID $id was deleted.");
                setFlash('success', 'Class deleted successfully.');
            } catch (Exception $e) {
                setFlash('danger', 'Error deleting class (linked to student enrollments): ' . $e->getMessage());
            }
        }
        redirect('/index.php?route=admin/classes');
    }

    // --- SUBJECTS CRUD & ASSIGNMENTS ---

    public function subjects() {
        $subjects = $this->subjectModel->getAll();
        $classes = $this->classModel->getAll();
        $teachers = $this->teacherModel->getActiveTeachers();
        
        require_once __DIR__ . '/../Views/admin/subjects.php';
    }

    public function createSubject() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = cleanInput($_POST['name']);
            $gradeRange = cleanInput($_POST['grade_range']);
            $isGroup = isset($_POST['is_group_subject']) ? 1 : 0;
            $groupNum = $isGroup && !empty($_POST['group_number']) ? cleanInput($_POST['group_number']) : null;

            if (empty($name) || empty($gradeRange)) {
                setFlash('danger', 'Please enter subject name and select grade range.');
            } else {
                try {
                    $this->subjectModel->create($name, $gradeRange, $isGroup, $groupNum);
                    logActivity('Created Subject', "Subject $name ($gradeRange) was created.");
                    setFlash('success', 'Subject created successfully.');
                } catch (Exception $e) {
                    setFlash('danger', 'Error creating subject: ' . $e->getMessage());
                }
            }
        }
        redirect('/index.php?route=admin/subjects');
    }

    public function editSubject() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = intval($_POST['id']);
            $name = cleanInput($_POST['name']);
            $gradeRange = cleanInput($_POST['grade_range']);
            $isGroup = isset($_POST['is_group_subject']) ? 1 : 0;
            $groupNum = $isGroup && !empty($_POST['group_number']) ? cleanInput($_POST['group_number']) : null;

            if (empty($name) || empty($gradeRange)) {
                setFlash('danger', 'Please enter subject name and select grade range.');
            } else {
                try {
                    $this->subjectModel->update($id, $name, $gradeRange, $isGroup, $groupNum);
                    logActivity('Updated Subject', "Subject ID $id ($name) was updated.");
                    setFlash('success', 'Subject details updated successfully.');
                } catch (Exception $e) {
                    setFlash('danger', 'Error updating subject: ' . $e->getMessage());
                }
            }
        }
        redirect('/index.php?route=admin/subjects');
    }

    public function deleteSubject() {
        if (isset($_GET['id'])) {
            $id = intval($_GET['id']);
            try {
                $subject = $this->subjectModel->getById($id);
                $this->subjectModel->delete($id);
                logActivity('Deleted Subject', "Subject ID $id ({$subject['name']}) was deleted.");
                setFlash('success', 'Subject deleted successfully.');
            } catch (Exception $e) {
                setFlash('danger', 'Error deleting subject (it may be mapped to classes/exams): ' . $e->getMessage());
            }
        }
        redirect('/index.php?route=admin/subjects');
    }

    public function assignSubject() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $classId = intval($_POST['class_id']);
            $subjectId = intval($_POST['subject_id']);
            $teacherId = intval($_POST['teacher_id']);

            try {
                $this->subjectModel->assignSubjectToClass($classId, $subjectId, $teacherId);
                logActivity('Assigned Subject to Class', "Subject ID $subjectId assigned to Class ID $classId.");
                setFlash('success', 'Subject assigned to class successfully.');
            } catch (Exception $e) {
                setFlash('danger', 'Error assigning subject: ' . $e->getMessage());
            }
        }
        redirect('/index.php?route=admin/subjects');
    }

    public function unassignSubject() {
        if (isset($_GET['class_id']) && isset($_GET['subject_id'])) {
            $classId = intval($_GET['class_id']);
            $subjectId = intval($_GET['subject_id']);
            try {
                $this->subjectModel->removeSubjectFromClass($classId, $subjectId);
                logActivity('Removed Subject from Class', "Subject ID $subjectId removed from Class ID $classId.");
                setFlash('success', 'Subject removed from class successfully.');
            } catch (Exception $e) {
                setFlash('danger', 'Error removing subject assignment: ' . $e->getMessage());
            }
        }
        redirect('/index.php?route=admin/subjects');
    }

    // --- ELECTIVES MANAGEMENT (GRADES 10-11) ---

    public function electives() {
        $activeYear = $this->classModel->getActiveAcademicYear();
        
        // Find Grade 10 and 11 students
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT s.id, s.admission_number, s.full_name, g.name as grade_name, sec.name as section_name, c.id as class_id
            FROM students s
            JOIN student_class sc ON s.id = sc.student_id
            JOIN classes c ON sc.class_id = c.id
            JOIN grades g ON c.grade_id = g.id
            JOIN sections sec ON c.section_id = sec.id
            WHERE g.name IN ('Grade 10', 'Grade 11') AND sc.academic_year_id = ? AND s.status = 'active'
            ORDER BY g.id, sec.id, s.full_name
        ");
        $stmt->execute([$activeYear['id']]);
        $students = $stmt->fetchAll();

        // Get group subjects for 10-11
        $group1 = $this->dbQuery("SELECT * FROM subjects WHERE grade_range = '10-11' AND is_group_subject = 1 AND group_number = '1'");
        $group2 = $this->dbQuery("SELECT * FROM subjects WHERE grade_range = '10-11' AND is_group_subject = 1 AND group_number = '2'");
        $group3 = $this->dbQuery("SELECT * FROM subjects WHERE grade_range = '10-11' AND is_group_subject = 1 AND group_number = '3'");

        // Get active assignments map
        $stmtAssigned = $db->prepare("
            SELECT student_id, subject_id FROM student_subject_assignments WHERE academic_year_id = ?
        ");
        $stmtAssigned->execute([$activeYear['id']]);
        $rawAssignments = $stmtAssigned->fetchAll();
        
        $assignments = [];
        foreach ($rawAssignments as $raw) {
            $assignments[$raw['student_id']][] = $raw['subject_id'];
        }

        require_once __DIR__ . '/../Views/admin/electives.php';
    }

    public function assignElectives() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $studentId = intval($_POST['student_id']);
            $g1 = intval($_POST['group_1'] ?? 0);
            $g2 = intval($_POST['group_2'] ?? 0);
            $g3 = intval($_POST['group_3'] ?? 0);

            $activeYear = $this->classModel->getActiveAcademicYear();
            $subjectIds = array_filter([$g1, $g2, $g3]);

            try {
                $this->studentModel->assignElectives($studentId, $subjectIds, $activeYear['id']);
                logActivity('Assigned Electives', "Assigned electives for Student ID $studentId in academic year {$activeYear['year']}.");
                setFlash('success', 'Elective subjects assigned successfully.');
            } catch (Exception $e) {
                setFlash('danger', 'Error assigning electives: ' . $e->getMessage());
            }
        }
        redirect('/index.php?route=admin/electives');
    }

    // --- USER MANAGEMENT ---

    public function users() {
        $users = $this->userModel->getAllUsers();
        $availableTeachers = $this->userModel->getTeachersWithNoUsers();
        require_once __DIR__ . '/../Views/admin/users.php';
    }

    public function createUser() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = cleanInput($_POST['username']);
            $password = $_POST['password'];
            $role = cleanInput($_POST['role']);
            $email = cleanInput($_POST['email']);
            $teacherId = !empty($_POST['teacher_id']) ? intval($_POST['teacher_id']) : null;

            if (empty($username) || empty($password) || empty($role) || empty($email)) {
                setFlash('danger', 'Please fill in all required fields.');
            } else {
                try {
                    $this->userModel->create($username, $password, $role, $email, $teacherId);
                    logActivity('Created User', "User Account '$username' with role '$role' was created.");
                    setFlash('success', 'User account created successfully.');
                } catch (Exception $e) {
                    setFlash('danger', 'Error creating user account (username may already be taken): ' . $e->getMessage());
                }
            }
        }
        redirect('/index.php?route=admin/users');
    }

    public function editUser() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = intval($_POST['id']);
            $username = cleanInput($_POST['username']);
            $email = cleanInput($_POST['email']);
            $password = !empty($_POST['password']) ? $_POST['password'] : null;

            if (empty($username) || empty($email)) {
                setFlash('danger', 'Please enter username and email.');
            } else {
                try {
                    $this->userModel->update($id, $username, $email, $password);
                    logActivity('Updated User', "User Account ID $id details updated.");
                    setFlash('success', 'User account updated successfully.');
                } catch (Exception $e) {
                    setFlash('danger', 'Error updating user: ' . $e->getMessage());
                }
            }
        }
        redirect('/index.php?route=admin/users');
    }

    public function deleteUser() {
        if (isset($_GET['id'])) {
            $id = intval($_GET['id']);
            if ($id === intval($_SESSION['user_id'])) {
                setFlash('danger', 'You cannot delete your own logged-in account.');
            } else {
                try {
                    $user = $this->userModel->getById($id);
                    $this->userModel->delete($id);
                    logActivity('Deleted User', "User Account ID $id ('{$user['username']}') was deleted.");
                    setFlash('success', 'User account deleted successfully.');
                } catch (Exception $e) {
                    setFlash('danger', 'Error deleting user: ' . $e->getMessage());
                }
            }
        }
        redirect('/index.php?route=admin/users');
    }

    // --- SYSTEM LOGS ---

    public function logs() {
        $search = cleanInput($_GET['search'] ?? '');
        $page = intval($_GET['page'] ?? 1);
        $limit = 50;
        $offset = ($page - 1) * $limit;

        $logs = $this->logModel->getLogs($search, $limit, $offset);
        $totalLogs = $this->logModel->getCount($search);
        $totalPages = ceil($totalLogs / $limit);

        require_once __DIR__ . '/../Views/admin/logs.php';
    }

    public function clearLogs() {
        try {
            $this->logModel->clearAll();
            logActivity('Cleared Logs', 'All activity audit logs cleared from system.');
            setFlash('success', 'All system activity logs cleared.');
        } catch (Exception $e) {
            setFlash('danger', 'Error clearing logs: ' . $e->getMessage());
        }
        redirect('/index.php?route=admin/logs');
    }

    private function dbQuery($sql) {
        return Database::getConnection()->query($sql)->fetchAll();
    }

}
