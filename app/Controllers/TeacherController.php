<?php

class TeacherController {
    private $teacherModel;
    private $classModel;
    private $subjectModel;
    private $attendanceModel;

    public function __construct() {
        requireRole('teacher');
        $this->teacherModel = new TeacherModel();
        $this->classModel = new ClassModel();
        $this->subjectModel = new SubjectModel();
        $this->attendanceModel = new AttendanceModel();
    }

    public function dashboard() {
        $userId = $_SESSION['user_id'];
        $teacher = $this->teacherModel->getByUserId($userId);

        if (!$teacher) {
            die("Error: No teacher profile found for this user account. Please contact an administrator to map your account.");
        }

        $activeYear = $this->classModel->getActiveAcademicYear();
        
        // Fetch classes taught by this teacher (class teacher OR subject teacher)
        $classes = $this->classModel->getClassesByTeacher($teacher['id'], $activeYear['id']);
        
        // Count total unique students supervised by this teacher
        $db = Database::getConnection();
        $stmtTotalStudents = $db->prepare("
            SELECT COUNT(DISTINCT sc.student_id) 
            FROM student_class sc
            JOIN classes c ON sc.class_id = c.id
            JOIN students s ON sc.student_id = s.id
            LEFT JOIN class_subjects cs ON c.id = cs.class_id
            WHERE (c.teacher_id = ? OR cs.teacher_id = ?) AND c.academic_year_id = ? AND s.status = 'active'
        ");
        $stmtTotalStudents->execute([$teacher['id'], $teacher['id'], $activeYear['id']]);
        $studentCount = $stmtTotalStudents->fetchColumn();

        // Get class teacher class id if any
        $stmtClassTeacher = $db->prepare("
            SELECT c.id, c.grade_id, c.section_id, g.name as grade_name, s.name as section_name 
            FROM classes c
            JOIN grades g ON c.grade_id = g.id
            JOIN sections s ON c.section_id = s.id
            WHERE c.teacher_id = ? AND c.academic_year_id = ?
        ");
        $stmtClassTeacher->execute([$teacher['id'], $activeYear['id']]);
        $ownClass = $stmtClassTeacher->fetch();

        // Fetch attendance warning students (attendance < 80%) for their own class
        $attendanceWarnings = [];
        if ($ownClass) {
            $attendanceWarnings = $this->attendanceModel->getLowAttendanceStudents($ownClass['id'], 80.00);
        }

        // Render dashboard view
        require_once __DIR__ . '/../Views/teacher/dashboard.php';
    }
}
