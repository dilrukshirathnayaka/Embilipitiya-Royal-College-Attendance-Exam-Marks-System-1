<?php
require_once __DIR__ . '/../../config/database.php';

class ClassModel {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function getAll($academicYearId = null) {
        $sql = "SELECT c.*, g.name as grade_name, s.name as section_name, t.full_name as teacher_name, ay.year as academic_year,
                (SELECT COUNT(*) FROM student_class sc JOIN students st ON sc.student_id = st.id WHERE sc.class_id = c.id AND st.status = 'active') as student_count
                FROM classes c 
                JOIN grades g ON c.grade_id = g.id 
                JOIN sections s ON c.section_id = s.id 
                LEFT JOIN teachers t ON c.teacher_id = t.id 
                JOIN academic_years ay ON c.academic_year_id = ay.id";
        
        $params = [];
        if ($academicYearId) {
            $sql .= " WHERE c.academic_year_id = ?";
            $params[] = $academicYearId;
        } else {
            $sql .= " WHERE ay.is_active = 1";
        }
        
        $sql .= " ORDER BY g.id, s.name";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->db->prepare("
            SELECT c.*, g.name as grade_name, s.name as section_name, t.full_name as teacher_name, ay.year as academic_year
            FROM classes c 
            JOIN grades g ON c.grade_id = g.id 
            JOIN sections s ON c.section_id = s.id 
            LEFT JOIN teachers t ON c.teacher_id = t.id 
            JOIN academic_years ay ON c.academic_year_id = ay.id
            WHERE c.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getClassesByTeacher($teacherId, $academicYearId = null) {
        $sql = "SELECT DISTINCT c.*, g.name as grade_name, s.name as section_name, ay.year as academic_year,
                (SELECT COUNT(*) FROM student_class sc JOIN students st ON sc.student_id = st.id WHERE sc.class_id = c.id AND st.status = 'active') as student_count
                FROM classes c
                JOIN grades g ON c.grade_id = g.id
                JOIN sections s ON c.section_id = s.id
                JOIN academic_years ay ON c.academic_year_id = ay.id
                -- Either they are the class teacher OR they teach a subject in that class
                LEFT JOIN class_subjects cs ON c.id = cs.class_id
                WHERE (c.teacher_id = ? OR cs.teacher_id = ?)";
        
        $params = [$teacherId, $teacherId];
        if ($academicYearId) {
            $sql .= " AND c.academic_year_id = ?";
            $params[] = $academicYearId;
        } else {
            $sql .= " AND ay.is_active = 1";
        }
        
        $sql .= " ORDER BY g.id, s.name";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function create($gradeId, $sectionId, $teacherId, $academicYearId) {
        $stmt = $this->db->prepare("INSERT INTO classes (grade_id, section_id, teacher_id, academic_year_id) VALUES (?, ?, ?, ?)");
        return $stmt->execute([$gradeId, $sectionId, $teacherId, $academicYearId]);
    }

    public function update($id, $gradeId, $sectionId, $teacherId, $academicYearId) {
        $stmt = $this->db->prepare("UPDATE classes SET grade_id = ?, section_id = ?, teacher_id = ?, academic_year_id = ? WHERE id = ?");
        return $stmt->execute([$gradeId, $sectionId, $teacherId, $academicYearId, $id]);
    }

    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM classes WHERE id = ?");
        return $stmt->execute([$id]);
    }

    // Lookup data helpers
    public function getGrades() {
        return $this->db->query("SELECT * FROM grades ORDER BY id")->fetchAll();
    }

    public function getSections() {
        return $this->db->query("SELECT * FROM sections ORDER BY id")->fetchAll();
    }

    public function getAcademicYears() {
        return $this->db->query("SELECT * FROM academic_years ORDER BY year DESC")->fetchAll();
    }

    public function getActiveAcademicYear() {
        return $this->db->query("SELECT * FROM academic_years WHERE is_active = 1 LIMIT 1")->fetch();
    }

    public function setActiveAcademicYear($id) {
        $this->db->beginTransaction();
        try {
            $this->db->exec("UPDATE academic_years SET is_active = 0");
            $stmt = $this->db->prepare("UPDATE academic_years SET is_active = 1 WHERE id = ?");
            $stmt->execute([$id]);
            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function createAcademicYear($year) {
        $stmt = $this->db->prepare("INSERT INTO academic_years (year, is_active) VALUES (?, 0)");
        return $stmt->execute([$year]);
    }
}
