<?php

class StudentReportController {
    private $studentModel;
    private $reportModel;
    private $markModel;
    private $classModel;

    public function __construct() {
        $this->studentModel = new StudentModel();
        $this->reportModel = new ReportModel();
        $this->markModel = new MarkModel();
        $this->classModel = new ClassModel();
    }

    public function index() {
        $terms = $this->markModel->getTerms();
        $pageTitle = 'Student Transcript Portal';
        
        // Render search view
        require_once __DIR__ . '/../Views/student/search.php';
    }

    public function search() {
        $terms = $this->markModel->getTerms();
        $pageTitle = 'Student Terminal Report Card';

        $admissionNumber = cleanInput($_GET['admission_number'] ?? $_POST['admission_number'] ?? '');
        $termId = intval($_GET['term_id'] ?? $_POST['term_id'] ?? 0);

        if (empty($admissionNumber) || $termId === 0) {
            setFlash('danger', 'Please enter a valid Admission Number and select a Term.');
            redirect('/index.php?route=student/report');
        }

        // Find student details by admission number
        $student = $this->studentModel->getByAdmissionNumber($admissionNumber);

        if (!$student) {
            setFlash('danger', 'Student not found or inactive. Please verify the Admission Number.');
            redirect('/index.php?route=student/report');
        }

        $studentId = intval($student['id']);
        $classId = intval($student['class_id'] ?? 0);

        if ($classId === 0) {
            setFlash('danger', 'Student is not enrolled in any class for the active academic year.');
            redirect('/index.php?route=student/report');
        }

        // Fetch class info
        $classInfo = $this->classModel->getById($classId);

        // Fetch student report card data
        $reportData = $this->reportModel->getStudentReportCardData($studentId, $classId, $termId);

        if (!$reportData) {
            setFlash('danger', 'Could not retrieve report card data for this student.');
            redirect('/index.php?route=student/report');
        }

        // Render transcript view
        require_once __DIR__ . '/../Views/student/transcript.php';
    }
}
