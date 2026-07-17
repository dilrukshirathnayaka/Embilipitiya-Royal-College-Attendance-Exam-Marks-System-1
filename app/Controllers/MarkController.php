<?php

class MarkController {
    private $teacherModel;
    private $classModel;
    private $subjectModel;
    private $markModel;

    public function __construct() {
        requireRole('teacher');
        $this->teacherModel = new TeacherModel();
        $this->classModel = new ClassModel();
        $this->subjectModel = new SubjectModel();
        $this->markModel = new MarkModel();
    }

    // --- WRITTEN EXAMS (Grades 3-11) ---

    public function index() {
        $userId = $_SESSION['user_id'];
        $teacher = $this->teacherModel->getByUserId($userId);

        $activeYear = $this->classModel->getActiveAcademicYear();
        $classes = $this->classModel->getClassesByTeacher($teacher['id'], $activeYear['id']);
        $terms = $this->markModel->getTerms();

        $selectedClassId = intval($_GET['class_id'] ?? 0);
        $selectedSubjectId = intval($_GET['subject_id'] ?? 0);
        $selectedTermId = intval($_GET['term_id'] ?? 0);

        $subjects = [];
        $studentsList = [];
        $classInfo = null;

        if ($selectedClassId > 0) {
            // Verify access
            $classInfo = $this->validateTeacherClassAccess($teacher['id'], $selectedClassId, $classes);
            
            // Check if class is Grade 1 or 2. If so, redirect to practicals!
            if ($classInfo['grade_name'] === 'Grade 1' || $classInfo['grade_name'] === 'Grade 2') {
                redirect("/index.php?route=teacher/practicals&class_id=$selectedClassId");
            }

            // Get subjects taught by this teacher in this class
            $subjects = $this->subjectModel->getSubjectsByTeacherAndClass($teacher['id'], $selectedClassId);

            if ($selectedSubjectId > 0 && $selectedTermId > 0) {
                // Verify subject is in the list
                $validSub = false;
                foreach ($subjects as $s) {
                    if (intval($s['id']) === $selectedSubjectId) {
                        $validSub = true;
                        break;
                    }
                }

                if (!$validSub) {
                    setFlash('danger', 'Unauthorized access to the selected subject.');
                    redirect('/index.php?route=teacher/marks');
                }

                $studentsList = $this->markModel->getMarksByClassSubjectTerm($selectedClassId, $selectedSubjectId, $selectedTermId);
            }
        }

        require_once __DIR__ . '/../Views/teacher/marks.php';
    }

    public function save() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $classId = intval($_POST['class_id']);
            $subjectId = intval($_POST['subject_id']);
            $termId = intval($_POST['term_id']);
            $marksInput = $_POST['marks'] ?? []; // Array [student_id => mark]

            $userId = $_SESSION['user_id'];
            $teacher = $this->teacherModel->getByUserId($userId);

            // Access validation
            $activeYear = $this->classModel->getActiveAcademicYear();
            $classes = $this->classModel->getClassesByTeacher($teacher['id'], $activeYear['id']);
            $this->validateTeacherClassAccess($teacher['id'], $classId, $classes);

            try {
                $this->markModel->saveMarks($classId, $subjectId, $termId, $marksInput, $userId);
                
                // Log action
                $classObj = $this->classModel->getById($classId);
                $subObj = $this->subjectModel->getById($subjectId);
                logActivity('Submitted Exam Marks', "Saved marks for Class {$classObj['grade_name']}-{$classObj['section_name']}, Subject: {$subObj['name']}, Term ID: $termId.");

                // Automatically pre-compute terminal classroom rankings to guarantee accurate placement
                try {
                    $reportModel = new ReportModel();
                    $reportModel->generateRankings($classId, $termId);
                } catch (Exception $rankEx) {
                    error_log("Failed to pre-compute class rankings: " . $rankEx->getMessage());
                }

                setFlash('success', 'Exam marks updated successfully.');
            } catch (Exception $e) {
                setFlash('danger', 'Error saving marks: ' . $e->getMessage());
            }

            redirect("/index.php?route=teacher/marks&class_id=$classId&subject_id=$subjectId&term_id=$termId");
        }
        redirect('/index.php?route=teacher/marks');
    }

    // --- PRACTICAL EVALUATIONS (Grades 1-2) ---

    public function practicals() {
        $userId = $_SESSION['user_id'];
        $teacher = $this->teacherModel->getByUserId($userId);

        $activeYear = $this->classModel->getActiveAcademicYear();
        $classes = $this->classModel->getClassesByTeacher($teacher['id'], $activeYear['id']);
        
        $activities = $this->markModel->getPracticalActivities();
        $terms = $this->markModel->getTerms();

        $selectedClassId = intval($_GET['class_id'] ?? 0);
        $selectedActivityId = intval($_GET['activity_id'] ?? 0);
        $selectedTermId = intval($_GET['term_id'] ?? 0);

        $studentsList = [];
        $classInfo = null;

        if ($selectedClassId > 0) {
            // Verify access
            $classInfo = $this->validateTeacherClassAccess($teacher['id'], $selectedClassId, $classes);

            // Check if class is Grade 1 or 2. If not, redirect to regular marks!
            if ($classInfo['grade_name'] !== 'Grade 1' && $classInfo['grade_name'] !== 'Grade 2') {
                redirect("/index.php?route=teacher/marks&class_id=$selectedClassId");
            }

            if ($selectedActivityId > 0 && $selectedTermId > 0) {
                $studentsList = $this->markModel->getPracticalEvaluationsByClassActivityTerm($selectedClassId, $selectedActivityId, $selectedTermId);
            }
        }

        require_once __DIR__ . '/../Views/teacher/practicals.php';
    }

    public function savePracticals() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $classId = intval($_POST['class_id']);
            $activityId = intval($_POST['activity_id']);
            $termId = intval($_POST['term_id']);
            $evalsInput = $_POST['evals'] ?? []; // Array [student_id => ['score' => score, 'comments' => comments]]

            $userId = $_SESSION['user_id'];
            $teacher = $this->teacherModel->getByUserId($userId);

            // Access validation
            $activeYear = $this->classModel->getActiveAcademicYear();
            $classes = $this->classModel->getClassesByTeacher($teacher['id'], $activeYear['id']);
            $this->validateTeacherClassAccess($teacher['id'], $classId, $classes);

            try {
                $this->markModel->savePracticalEvaluations($classId, $activityId, $termId, $evalsInput, $userId);
                
                // Log action
                $classObj = $this->classModel->getById($classId);
                logActivity('Submitted Practical Evaluations', "Saved practical scores for Class {$classObj['grade_name']}-{$classObj['section_name']}, Activity ID: $activityId, Term ID: $termId.");

                setFlash('success', 'Practical evaluations updated successfully.');
            } catch (Exception $e) {
                setFlash('danger', 'Error saving evaluations: ' . $e->getMessage());
            }

            redirect("/index.php?route=teacher/practicals&class_id=$classId&activity_id=$activityId&term_id=$termId");
        }
        redirect('/index.php?route=teacher/practicals');
    }

    // Helper: Validates class access and returns class details
    private function validateTeacherClassAccess($teacherId, $classId, $classesList) {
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
}
