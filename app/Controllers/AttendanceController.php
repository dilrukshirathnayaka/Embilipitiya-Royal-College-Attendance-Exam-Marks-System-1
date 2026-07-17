<?php

class AttendanceController {
    private $teacherModel;
    private $classModel;
    private $attendanceModel;

    public function __construct() {
        requireRole('teacher');
        $this->teacherModel = new TeacherModel();
        $this->classModel = new ClassModel();
        $this->attendanceModel = new AttendanceModel();
    }

    public function index() {
        $userId = $_SESSION['user_id'];
        $teacher = $this->teacherModel->getByUserId($userId);
        
        $activeYear = $this->classModel->getActiveAcademicYear();
        $classes = $this->classModel->getClassesByTeacher($teacher['id'], $activeYear['id']);

        $selectedClassId = intval($_GET['class_id'] ?? 0);
        $selectedDate = cleanInput($_GET['date'] ?? date('Y-m-d'));

        // If class is selected, load student attendance list
        $attendanceList = [];
        $classInfo = null;
        if ($selectedClassId > 0) {
            // Verify teacher has access to this class
            $hasAccess = false;
            foreach ($classes as $cl) {
                if (intval($cl['id']) === $selectedClassId) {
                    $hasAccess = true;
                    $classInfo = $cl;
                    break;
                }
            }

            if (!$hasAccess) {
                setFlash('danger', 'Unauthorized access to the selected class.');
                redirect('/index.php?route=teacher/dashboard');
            }

            $attendanceList = $this->attendanceModel->getAttendanceByDate($selectedClassId, $selectedDate);
        }

        require_once __DIR__ . '/../Views/teacher/attendance.php';
    }

    public function save() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $classId = intval($_POST['class_id']);
            $date = cleanInput($_POST['date']);
            $attendanceData = $_POST['attendance'] ?? []; // Map of [student_id => status]

            $userId = $_SESSION['user_id'];
            $teacher = $this->teacherModel->getByUserId($userId);

            // Access validation
            $activeYear = $this->classModel->getActiveAcademicYear();
            $classes = $this->classModel->getClassesByTeacher($teacher['id'], $activeYear['id']);
            $hasAccess = false;
            foreach ($classes as $cl) {
                if (intval($cl['id']) === $classId) {
                    $hasAccess = true;
                    break;
                }
            }

            if (!$hasAccess) {
                setFlash('danger', 'Unauthorized access to save attendance.');
                redirect('/index.php?route=teacher/dashboard');
            }

            if (empty($date)) {
                setFlash('danger', 'Please choose a valid date.');
                redirect("/index.php?route=teacher/attendance&class_id=$classId");
            }

            try {
                $this->attendanceModel->saveAttendance($classId, $date, $attendanceData, $userId);
                
                // Get class name details for logging
                $classObj = $this->classModel->getById($classId);
                logActivity('Submitted Attendance', "Attendance for Class {$classObj['grade_name']}-{$classObj['section_name']} on date $date saved.");
                
                setFlash('success', 'Attendance record saved successfully.');
            } catch (Exception $e) {
                setFlash('danger', 'Error saving attendance: ' . $e->getMessage());
            }

            redirect("/index.php?route=teacher/attendance&class_id=$classId&date=$date");
        }
        redirect('/index.php?route=teacher/attendance');
    }
}
