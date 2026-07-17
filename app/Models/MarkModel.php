<?php
require_once __DIR__ . '/../../config/database.php';

class MarkModel {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    // --- WRITTEN EXAMS (Grades 3 to 11) ---

    public function getMarksByClassSubjectTerm($classId, $subjectId, $termId) {
        // Find if subject is group subject
        $stmtSub = $this->db->prepare("SELECT is_group_subject, grade_range FROM subjects WHERE id = ?");
        $stmtSub->execute([$subjectId]);
        $sub = $stmtSub->fetch();

        if ($sub && $sub['is_group_subject'] && $sub['grade_range'] === '10-11') {
            // For Grades 10-11, only fetch students who are assigned to this subject
            $stmt = $this->db->prepare("
                SELECT s.id as student_id, s.admission_number, s.full_name, m.mark, m.id as mark_id
                FROM students s
                JOIN student_class sc ON s.id = sc.student_id
                JOIN student_subject_assignments ssa ON s.id = ssa.student_id AND sc.academic_year_id = ssa.academic_year_id
                LEFT JOIN marks m ON s.id = m.student_id AND m.class_id = ? AND m.subject_id = ? AND m.term_id = ?
                WHERE sc.class_id = ? AND ssa.subject_id = ? AND s.status = 'active'
                ORDER BY s.full_name
            ");
            $stmt->execute([$classId, $subjectId, $termId, $classId, $subjectId]);
            return $stmt->fetchAll();
        } else {
            // For core subjects and all other grades, display all students in class
            $stmt = $this->db->prepare("
                SELECT s.id as student_id, s.admission_number, s.full_name, m.mark, m.id as mark_id
                FROM students s
                JOIN student_class sc ON s.id = sc.student_id
                LEFT JOIN marks m ON s.id = m.student_id AND m.class_id = ? AND m.subject_id = ? AND m.term_id = ?
                WHERE sc.class_id = ? AND s.status = 'active'
                ORDER BY s.full_name
            ");
            $stmt->execute([$classId, $subjectId, $termId, $classId]);
            return $stmt->fetchAll();
        }
    }

    public function saveMarks($classId, $subjectId, $termId, $marksData, $userId) {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("
                INSERT INTO marks (student_id, class_id, subject_id, term_id, mark, entered_by)
                VALUES (?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE mark = VALUES(mark), entered_by = VALUES(entered_by)
            ");
            
            foreach ($marksData as $studentId => $mark) {
                if ($mark === '' || $mark === null) {
                    // Delete mark if clear
                    $stmtDel = $this->db->prepare("DELETE FROM marks WHERE student_id = ? AND class_id = ? AND subject_id = ? AND term_id = ?");
                    $stmtDel->execute([$studentId, $classId, $subjectId, $termId]);
                } else {
                    $markVal = floatval($mark);
                    if ($markVal >= 0 && $markVal <= 100) {
                        $stmt->execute([$studentId, $classId, $subjectId, $termId, $markVal, $userId]);
                    }
                }
            }
            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    // --- PRACTICAL EVALUATIONS (Grades 1 to 2) ---

    public function getPracticalActivities() {
        return $this->db->query("SELECT * FROM practical_activities ORDER BY id")->fetchAll();
    }

    public function getPracticalEvaluationsByClassActivityTerm($classId, $activityId, $termId) {
        $stmt = $this->db->prepare("
            SELECT s.id as student_id, s.admission_number, s.full_name, pe.score, pe.comments, pe.id as evaluation_id
            FROM students s
            JOIN student_class sc ON s.id = sc.student_id
            LEFT JOIN practical_evaluations pe ON s.id = pe.student_id AND pe.class_id = ? AND pe.practical_activity_id = ? AND pe.term_id = ?
            WHERE sc.class_id = ? AND s.status = 'active'
            ORDER BY s.full_name
        ");
        $stmt->execute([$classId, $activityId, $termId, $classId]);
        return $stmt->fetchAll();
    }

    public function savePracticalEvaluations($classId, $activityId, $termId, $evalsData, $userId) {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("
                INSERT INTO practical_evaluations (student_id, class_id, practical_activity_id, term_id, score, comments, entered_by)
                VALUES (?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE score = VALUES(score), comments = VALUES(comments), entered_by = VALUES(entered_by)
            ");
            
            foreach ($evalsData as $studentId => $data) {
                $score = isset($data['score']) ? trim($data['score']) : '';
                $comment = isset($data['comments']) ? cleanInput($data['comments']) : '';

                if ($score === '') {
                    // Delete evaluation if score is empty
                    $stmtDel = $this->db->prepare("DELETE FROM practical_evaluations WHERE student_id = ? AND class_id = ? AND practical_activity_id = ? AND term_id = ?");
                    $stmtDel->execute([$studentId, $classId, $activityId, $termId]);
                } else {
                    $scoreVal = intval($score);
                    if ($scoreVal >= 1 && $scoreVal <= 10) {
                        $stmt->execute([$studentId, $classId, $activityId, $termId, $scoreVal, $comment, $userId]);
                    }
                }
            }
            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function getTerms() {
        return $this->db->query("SELECT * FROM terms ORDER BY id")->fetchAll();
    }
}
