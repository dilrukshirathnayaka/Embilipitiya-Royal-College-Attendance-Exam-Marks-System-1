<?php
require_once __DIR__ . '/../../config/database.php';

class SubjectModel {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function getAll() {
        return $this->db->query("SELECT * FROM subjects ORDER BY grade_range, is_group_subject, group_number, name")->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM subjects WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getByGradeRange($range) {
        $stmt = $this->db->prepare("SELECT * FROM subjects WHERE grade_range = ? ORDER BY is_group_subject, group_number, name");
        $stmt->execute([$range]);
        return $stmt->fetchAll();
    }

    public function create($name, $gradeRange, $isGroup = 0, $groupNum = null) {
        $stmt = $this->db->prepare("INSERT INTO subjects (name, grade_range, is_group_subject, group_number) VALUES (?, ?, ?, ?)");
        return $stmt->execute([$name, $gradeRange, $isGroup, $groupNum]);
    }

    public function update($id, $name, $gradeRange, $isGroup = 0, $groupNum = null) {
        $stmt = $this->db->prepare("UPDATE subjects SET name = ?, grade_range = ?, is_group_subject = ?, group_number = ? WHERE id = ?");
        return $stmt->execute([$name, $gradeRange, $isGroup, $groupNum, $id]);
    }

    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM subjects WHERE id = ?");
        return $stmt->execute([$id]);
    }

    // Class Subjects Assignments (which subjects are offered in a class and who teaches them)
    public function getClassSubjects($classId) {
        $stmt = $this->db->prepare("
            SELECT cs.*, s.name as subject_name, s.grade_range, s.is_group_subject, s.group_number, t.full_name as teacher_name 
            FROM class_subjects cs
            JOIN subjects s ON cs.subject_id = s.id
            LEFT JOIN teachers t ON cs.teacher_id = t.id
            WHERE cs.class_id = ?
            ORDER BY s.is_group_subject, s.group_number, s.name
        ");
        $stmt->execute([$classId]);
        return $stmt->fetchAll();
    }

    public function assignSubjectToClass($classId, $subjectId, $teacherId = null) {
        $stmt = $this->db->prepare("
            INSERT INTO class_subjects (class_id, subject_id, teacher_id) VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE teacher_id = ?
        ");
        return $stmt->execute([$classId, $subjectId, $teacherId, $teacherId]);
    }

    public function removeSubjectFromClass($classId, $subjectId) {
        $stmt = $this->db->prepare("DELETE FROM class_subjects WHERE class_id = ? AND subject_id = ?");
        return $stmt->execute([$classId, $subjectId]);
    }

    // Get subjects taught by a specific teacher in a class
    public function getSubjectsByTeacherAndClass($teacherId, $classId) {
        $stmt = $this->db->prepare("
            SELECT s.* FROM class_subjects cs
            JOIN subjects s ON cs.subject_id = s.id
            WHERE cs.class_id = ? AND cs.teacher_id = ?
            ORDER BY s.name
        ");
        $stmt->execute([$classId, $teacherId]);
        return $stmt->fetchAll();
    }
}
