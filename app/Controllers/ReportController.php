<?php

class ReportController {
    private $teacherModel;
    private $classModel;
    private $reportModel;
    private $markModel;
    private $studentModel;

    public function __construct() {
        requireRole('teacher');
        $this->teacherModel = new TeacherModel();
        $this->classModel = new ClassModel();
        $this->reportModel = new ReportModel();
        $this->markModel = new MarkModel();
        $this->studentModel = new StudentModel();
    }

    public function index() {
        $userId = $_SESSION['user_id'];
        $teacher = $this->teacherModel->getByUserId($userId);

        $activeYear = $this->classModel->getActiveAcademicYear();
        // Get classes where they are the class teacher OR teach subjects
        $classes = $this->classModel->getClassesByTeacher($teacher['id'], $activeYear['id']);
        $terms = $this->markModel->getTerms();

        $selectedClassId = intval($_GET['class_id'] ?? 0);
        $selectedTermId = intval($_GET['term_id'] ?? 0);

        $studentsPerformance = [];
        $classInfo = null;

        if ($selectedClassId > 0 && $selectedTermId > 0) {
            // Verify access
            $classInfo = $this->validateAccess($teacher['id'], $selectedClassId, $classes);

            // Fetch students ranking/performance list
            $studentsPerformance = $this->reportModel->getClassPerformanceSummary($selectedClassId, $selectedTermId);
            
            // If empty, it means rankings need to be generated!
            // Or we can let them generate via a button.
        }

        require_once __DIR__ . '/../Views/teacher/reports.php';
    }

    public function generateRankings() {
        $classId = intval($_GET['class_id'] ?? 0);
        $termId = intval($_GET['term_id'] ?? 0);

        if ($classId === 0 || $termId === 0) {
            setFlash('danger', 'Invalid parameters.');
            redirect('/index.php?route=teacher/reports');
        }

        $userId = $_SESSION['user_id'];
        $teacher = $this->teacherModel->getByUserId($userId);

        $activeYear = $this->classModel->getActiveAcademicYear();
        $classes = $this->classModel->getClassesByTeacher($teacher['id'], $activeYear['id']);

        // Verify access
        $classInfo = $this->validateAccess($teacher['id'], $classId, $classes);

        try {
            $this->reportModel->generateRankings($classId, $termId);
            logActivity('Generated Rankings', "Rankings and term calculations computed for Class {$classInfo['grade_name']}-{$classInfo['section_name']}, Term ID: $termId.");
            
            // Automatically send SMS notifications to all parents in the class upon rankings generation
            $studentsList = $this->studentModel->getByClass($classId);
            $smsSentCount = 0;
            foreach ($studentsList as $s) {
                try {
                    $studentData = $this->studentModel->getById($s['id']);
                    $reportData = $this->reportModel->getStudentReportCardData($s['id'], $classId, $termId);
                    if ($studentData && $reportData) {
                        $this->sendSingleStudentSms($studentData, $classInfo, $termId, $reportData);
                        $smsSentCount++;
                    }
                } catch (Exception $smsEx) {
                    error_log("Failed to send automatic terminal marks SMS to student ID {$s['id']}: " . $smsEx->getMessage());
                }
            }

            setFlash('success', "Class rankings computed successfully. Sent $smsSentCount SMS notifications to parents.");
        } catch (Exception $e) {
            setFlash('danger', 'Error generating rankings: ' . $e->getMessage());
        }

        redirect("/index.php?route=teacher/reports&class_id=$classId&term_id=$termId");
    }

    public function reportCard() {
        $studentId = intval($_GET['student_id'] ?? 0);
        $classId = intval($_GET['class_id'] ?? 0);
        $termId = intval($_GET['term_id'] ?? 0);

        if ($studentId === 0 || $classId === 0 || $termId === 0) {
            setFlash('danger', 'Invalid parameters to generate report card.');
            redirect('/index.php?route=teacher/reports');
        }

        $userId = $_SESSION['user_id'];
        $teacher = $this->teacherModel->getByUserId($userId);

        $activeYear = $this->classModel->getActiveAcademicYear();
        $classes = $this->classModel->getClassesByTeacher($teacher['id'], $activeYear['id']);

        // Verify access
        $classInfo = $this->validateAccess($teacher['id'], $classId, $classes);

        // Fetch student report card data
        $reportData = $this->reportModel->getStudentReportCardData($studentId, $classId, $termId);

        if (!$reportData) {
            setFlash('danger', 'Student record not found or inactive.');
            redirect("/index.php?route=teacher/reports&class_id=$classId&term_id=$termId");
        }

        require_once __DIR__ . '/../Views/teacher/report_card.php';
    }

    public function saveComments() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $studentId = intval($_POST['student_id']);
            $classId = intval($_POST['class_id']);
            $termId = intval($_POST['term_id']);
            $comments = $_POST['comments'] ?? '';

            $userId = $_SESSION['user_id'];
            $teacher = $this->teacherModel->getByUserId($userId);

            $activeYear = $this->classModel->getActiveAcademicYear();
            $classes = $this->classModel->getClassesByTeacher($teacher['id'], $activeYear['id']);
            
            // Verify access
            $classInfo = $this->validateAccess($teacher['id'], $classId, $classes);

            try {
                $this->reportModel->saveComments($studentId, $classId, $termId, $comments);
                logActivity('Saved Report Comments', "Class teacher added remarks on Student ID $studentId report card for Term ID $termId.");
                setFlash('success', 'Teacher comments saved successfully.');
            } catch (Exception $e) {
                setFlash('danger', 'Error saving comments: ' . $e->getMessage());
            }

            redirect("/index.php?route=teacher/reports/card&student_id=$studentId&class_id=$classId&term_id=$termId");
        }
        redirect('/index.php?route=teacher/reports');
    }

    // Helper: Verify teacher has access to this class
    private function validateAccess($teacherId, $classId, $classesList) {
        $hasAccess = false;
        $classDetails = null;
        foreach ($classesList as $cl) {
            if (intval($cl['id']) === $classId) {
                $hasAccess = true;
                $classDetails = $cl;
                break;
            }
        }

        if (!$hasAccess) {
            setFlash('danger', 'Unauthorized access to the selected class.');
            redirect('/index.php?route=teacher/dashboard');
        }
        return $classDetails;
    }

    public function sendStudentSms() {
        $studentId = intval($_GET['student_id'] ?? 0);
        $classId = intval($_GET['class_id'] ?? 0);
        $termId = intval($_GET['term_id'] ?? 0);

        if ($studentId === 0 || $classId === 0 || $termId === 0) {
            setFlash('danger', 'Invalid parameters.');
            redirect('/index.php?route=teacher/reports');
        }

        $userId = $_SESSION['user_id'];
        $teacher = $this->teacherModel->getByUserId($userId);
        $activeYear = $this->classModel->getActiveAcademicYear();
        $classes = $this->classModel->getClassesByTeacher($teacher['id'], $activeYear['id']);
        
        // Verify access
        $classInfo = $this->validateAccess($teacher['id'], $classId, $classes);

        try {
            $student = $this->studentModel->getById($studentId);
            if (!$student) {
                throw new Exception("Student not found.");
            }

            $reportData = $this->reportModel->getStudentReportCardData($studentId, $classId, $termId);
            if (!$reportData) {
                throw new Exception("Report card data not found.");
            }

            $this->sendSingleStudentSms($student, $classInfo, $termId, $reportData);
            setFlash('success', 'SMS notification sent to parent successfully.');
        } catch (Exception $e) {
            setFlash('danger', 'Error: ' . $e->getMessage());
        }

        redirect("/index.php?route=teacher/reports/card&student_id=$studentId&class_id=$classId&term_id=$termId");
    }

    public function sendClassSms() {
        $classId = intval($_GET['class_id'] ?? 0);
        $termId = intval($_GET['term_id'] ?? 0);

        if ($classId === 0 || $termId === 0) {
            setFlash('danger', 'Invalid parameters.');
            redirect('/index.php?route=teacher/reports');
        }

        $userId = $_SESSION['user_id'];
        $teacher = $this->teacherModel->getByUserId($userId);
        $activeYear = $this->classModel->getActiveAcademicYear();
        $classes = $this->classModel->getClassesByTeacher($teacher['id'], $activeYear['id']);
        
        // Verify access
        $classInfo = $this->validateAccess($teacher['id'], $classId, $classes);

        try {
            $studentsList = $this->studentModel->getByClass($classId);
            if (empty($studentsList)) {
                throw new Exception("No active students found in this class.");
            }

            $sentCount = 0;
            foreach ($studentsList as $s) {
                try {
                    $studentData = $this->studentModel->getById($s['id']);
                    $reportData = $this->reportModel->getStudentReportCardData($s['id'], $classId, $termId);
                    if ($studentData && $reportData) {
                        $this->sendSingleStudentSms($studentData, $classInfo, $termId, $reportData);
                        $sentCount++;
                    }
                } catch (Exception $smsEx) {
                    error_log("Failed to send bulk SMS: " . $smsEx->getMessage());
                }
            }

            setFlash('success', "SMS notifications sent to $sentCount parent(s) successfully.");
        } catch (Exception $e) {
            setFlash('danger', 'Error: ' . $e->getMessage());
        }

        redirect("/index.php?route=teacher/reports&class_id=$classId&term_id=$termId");
    }

    private function sendSingleStudentSms($student, $classInfo, $termId, $reportData) {
        $db = Database::getConnection();
        $stmtTerm = $db->prepare("SELECT name FROM terms WHERE id = ?");
        $stmtTerm->execute([$termId]);
        $termName = $stmtTerm->fetchColumn() ?: "Term $termId";

        $isPrimary = ($classInfo['grade_name'] === 'Grade 1' || $classInfo['grade_name'] === 'Grade 2');
        $studentName = $student['full_name'];
        $admissionNo = $student['admission_number'];
        $parentName = $student['parent_name'];
        $parentContact = $student['parent_contact'];

        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
        $domainName = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $cleanBaseUrl = rtrim(BASE_URL, '/');
        
        $url = $protocol . $domainName . $cleanBaseUrl . '/index.php?route=student/report/search&admission_number=' . urlencode($admissionNo) . '&term_id=' . $termId;

        if ($isPrimary) {
            $message = "Dear $parentName, the terminal report card for $studentName (Admission No: $admissionNo) for $termName is now available. View it online here: $url - Embilipitiya Royal College";
        } else {
            $avg = number_format($reportData['summary']['average_marks'] ?? 0.00, 2);
            $rank = $reportData['summary']['class_rank'] ?? '-';
            
            if ($rank === '-') {
                $message = "Dear $parentName, the terminal report card for $studentName (Admission No: $admissionNo) for $termName is now available. View it online here: $url - Embilipitiya Royal College";
            } else {
                $message = "Dear $parentName, the terminal report card for $studentName (Admission No: $admissionNo) for $termName has been published. Average Mark: $avg%, Class Rank: $rank. View it online here: $url - Embilipitiya Royal College";
            }
        }

        return SmsHelper::send($parentName, $parentContact, $message);
    }
}
